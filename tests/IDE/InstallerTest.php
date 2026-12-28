<?php

namespace IDE\Tests;

use IDE\Installer;
use IDE\Writer;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class InstallerTest extends TestCase {

    private string $dir;

    protected function setUp(): void {
        $this->dir = sys_get_temp_dir() . '/opencart_ide_' . bin2hex(random_bytes(6));
    }

    protected function tearDown(): void {
        (new Filesystem())->remove($this->dir);
    }

    private function write(string $path, string $content): void {
        (new Filesystem())->dumpFile($this->dir . '/' . $path, $content);
    }

    private function read(string $path): string {
        return file_get_contents($this->dir . '/' . $path);
    }

    private function createOpencart4(): void {
        $base = "<?php\n/**\n * @package OpenCart\n */\nnamespace Opencart\\System\\Engine;\n/**\n * Class %1\$s\n *\n * @mixin Registry\n */\nclass %1\$s {\n\t// abstract\n}\n";

        $this->write('system/engine/controller.php', sprintf($base, 'Controller'));
        $this->write('system/engine/model.php', sprintf($base, 'Model'));
        $this->write('system/engine/loader.php', sprintf($base, 'Loader'));
        $this->write('system/library/db.php', "<?php\nnamespace Opencart\\System\\Library;\nclass DB {\n}\n");
        $this->write('system/library/mail.php', "<?php\nnamespace Opencart\\System\\Library;\nclass Mail {\n}\n");
        $this->write('system/library/cart/cart.php', "<?php\nnamespace Opencart\\System\\Library\\Cart;\nclass Cart {\n}\n");

        $model = "<?php\nnamespace Opencart\\%s;\n/**\n * Class Foo\n */\nclass %s extends \\Opencart\\System\\Engine\\Model {\n}\n";
        // renamed admin directory
        $this->write('backoffice/model/design/seo_url.php', sprintf($model, 'Admin\Model\Design', 'SeoUrl'));
        $this->write('catalog/model/design/seo_url.php', sprintf($model, 'Catalog\Model\Design', 'SeoUrl'));
        $this->write('install/model/install/install.php', sprintf($model, 'Install\Model\Install', 'Install'));
        $this->write('extension/opencart/catalog/model/payment/cod.php', sprintf($model, 'Catalog\Model\Extension\Opencart\Payment', 'Cod'));
    }

    public function testOpencart4(): void {
        $this->createOpencart4();
        Installer::build($this->dir);

        $expected = "<?php\n/**\n * @package OpenCart\n */\nnamespace Opencart\\System\\Engine;\n/**\n * Class Controller\n *\n * @mixin Registry\n"
            . " * @property \\Opencart\\System\\Library\\Cart\\Cart \$cart\n"
            . " * @property \\Opencart\\System\\Library\\DB \$db\n"
            . " * @property \\Opencart\\System\\Engine\\Loader \$load\n"
            . " * @property \\Opencart\\Admin\\Model\\Design\\SeoUrl|\\Opencart\\Catalog\\Model\\Design\\SeoUrl \$model_design_seo_url\n"
            . " * @property \\Opencart\\Catalog\\Model\\Extension\\Opencart\\Payment\\Cod \$model_extension_opencart_payment_cod\n"
            . " */\nclass Controller {\n\t// abstract\n}\n";

        $this->assertSame($expected, $this->read('system/engine/controller.php'));
        $this->assertSame(str_replace('Controller', 'Model', $expected), $this->read('system/engine/model.php'));
    }

    public function testRunningAgainOnlyDropsRemovedModels(): void {
        $this->createOpencart4();
        Installer::build($this->dir);
        $first = $this->read('system/engine/controller.php');

        Installer::build($this->dir);
        $this->assertSame($first, $this->read('system/engine/controller.php'));

        unlink($this->dir . '/extension/opencart/catalog/model/payment/cod.php');
        Installer::build($this->dir);
        $this->assertSame(
            preg_replace('/^.*payment_cod\n/m', '', $first),
            $this->read('system/engine/controller.php')
        );
    }

    public function testOpencart3(): void {
        $this->write('system/engine/controller.php', "<?php\nabstract class Controller {\n}\n");
        $this->write('system/engine/model.php', "<?php\nabstract class Model {\n}\n");
        $this->write('admin/model/catalog/product.php', "<?php\nclass ModelCatalogProduct extends Model {\n}\n");
        $this->write('catalog/model/catalog/product.php', "<?php\nclass ModelCatalogProduct extends Model {\n}\n");
        Installer::build($this->dir);

        $this->assertSame(
            "<?php\n/**\n * @property \\ModelCatalogProduct \$model_catalog_product\n */\nabstract class Controller {\n}\n",
            $this->read('system/engine/controller.php')
        );
    }

    public function testReplacesTheOutputOfVersion1AndKeepsCustomTags(): void {
        $this->write('controller.php', "<?php  \n \t/**\n\t* @property ModelOld \$model_old \n\t* @property DB \$db \n\t* @property Foo \$foo \n\t**/\n abstract class Controller {\n}\n");
        new Writer(['db' => ['\DB']], $this->dir . '/controller.php');

        $content = $this->read('controller.php');
        $this->assertStringNotContainsString('model_old', $content);
        $this->assertStringContainsString('@property Foo $foo', $content);
        $this->assertSame(1, substr_count($content, '$db'));
        $this->assertStringEndsWith(" * @property \\DB \$db\n */\nabstract class Controller {\n}\n", $content);
    }

    public function testFileWithoutClassIsNotModified(): void {
        $this->write('controller.php', "<?php\n// nothing\n");

        try {
            new Writer(['db' => ['\DB']], $this->dir . '/controller.php');
            $this->fail('An exception was expected');
        } catch (\RuntimeException) {
            $this->assertSame("<?php\n// nothing\n", $this->read('controller.php'));
        }
    }
}
