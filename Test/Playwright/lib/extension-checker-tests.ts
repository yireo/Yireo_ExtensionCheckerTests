import {test as baseTest, expect, Page} from '@playwright/test';
import {spawnSync} from 'child_process';

export {expect};

export type Theme = 'luma' | 'hyva';

export const HYVA_THEME = 'Hyva/default-csp';

export const PRODUCT = {sku: 'yireo-extensioncheckertests-product', name: 'Yireo ExtensionCheckerTests Product'};

export const FIXTURE_MODULES_PATH = 'vendor/yireo/module-extension-checker-tests/Test/Integration/_modules';

const token = () => process.env.TEST_TOKEN;

export const test = baseTest.extend<{ pageErrors: string[] }>({
    pageErrors: async ({page}, use) => {
        const pageErrors: string[] = [];
        page.on('pageerror', error => pageErrors.push(error.message));
        await use(pageErrors);
    },
});

/**
 * Run bin/magento through `docker exec` when PHP lives in another container (PHP_CONTAINER in GitHub Actions),
 * otherwise directly (Hersir, where the Playwright container shares the Magento volume)
 */
export function runMagento(args: string[]): { status: number, stdout: string, stderr: string } {
    const magentoRoot = process.env.MAGENTO_ROOT || '/tmp/magento';
    const phpContainer = (process.env.PHP_CONTAINER ?? '').trim();
    const magentoArgs = ['-d', 'memory_limit=-1', magentoRoot + '/bin/magento', ...args, '--no-ansi'];
    const options = {encoding: 'utf8' as const, maxBuffer: 64 * 1024 * 1024};

    const result = phpContainer
        ? spawnSync('docker', ['exec', '-u', 'root', '-w', magentoRoot, phpContainer, 'php', ...magentoArgs], options)
        : spawnSync('php', magentoArgs, {...options, cwd: magentoRoot});

    if (result.error) {
        throw result.error;
    }

    return {status: result.status ?? 1, stdout: result.stdout ?? '', stderr: result.stderr ?? ''};
}

export function scanFixtureModule(moduleName: string): { status: number, messages: any[] } {
    const args = ['yireo_extensionchecker:scan', '--path=' + FIXTURE_MODULES_PATH + '/' + moduleName, '--skip-license-check', '--format=json'];
    const result = runMagento(args);
    const details = `bin/magento ${args.join(' ')} exited with ${result.status}: ${result.stderr}${result.stdout}`.slice(0, 2000);

    try {
        return {status: result.status, messages: JSON.parse(result.stdout)};
    } catch (error) {
        throw new Error('No JSON output of ' + details);
    }
}

/**
 * Configure the store via the Loki_FunctionalTests endpoint
 *
 * The endpoint falls back to Magento/luma whenever `theme` is missing, so a Hyva run must pass it every time
 */
export async function configureStore(page: Page, theme: Theme) {
    const requestData: Record<string, any> = {product: PRODUCT};
    if (theme === 'hyva') {
        requestData.theme = HYVA_THEME;
    }

    const response = await page.request.post('/loki_functional_tests/index/configure?token=' + token(), {
        form: {config: JSON.stringify(requestData)},
    });

    const body = await response.text();
    let data: any;
    try {
        data = JSON.parse(body);
    } catch (error) {
        throw new Error(`Configure endpoint returned no JSON (status ${response.status()}): ${body.slice(0, 500)}`);
    }

    const errors: string[] = [...(data.error ? [String(data.error)] : []), ...(data.result?.theme?.errors ?? [])];
    if (errors.length > 0) {
        throw new Error('Configure error: ' + errors.join(', '));
    }
}

export async function expectPageIsRendered(page: Page, theme: Theme, url: string) {
    const response = await page.goto(url);
    expect(response?.status(), `Status of ${url}`).toBe(200);
    await expect(page.locator('body')).toBeVisible();
    await expect(page.locator('body'), `Error page on ${url}`).not.toContainText('There has been an error processing your request');

    const hasRequireJs = await page.evaluate(() => typeof (window as any).require === 'function');
    expect(hasRequireJs, `RequireJS on ${url}`).toBe(theme === 'luma');
}

/**
 * Scenarios shared by the Luma and Hyva spec files: This package only ships tests and fixture modules, so these
 * tests check that the storefront keeps rendering with it enabled and that the fixtures can be scanned
 */
export function defineExtensionCheckerTestsTests(theme: Theme) {
    test.beforeEach(async function ({page}) {
        await configureStore(page, theme);
    });

    test('renders the storefront with the module enabled', async function ({page, pageErrors}) {
        await expectPageIsRendered(page, theme, '/');
        await expectPageIsRendered(page, theme, '/' + PRODUCT.sku + '.html');
        await expect(page.locator('body')).toContainText(PRODUCT.name);
        await expectPageIsRendered(page, theme, '/customer/account/login/');
        expect(pageErrors).toEqual([]);
    });

    test('scans a fixture module by path and keeps the storefront working', async function ({page, pageErrors}) {
        test.setTimeout(Math.max(test.info().timeout, 180000));

        const {status, messages} = scanFixtureModule('Yireo_Test3');
        expect(status).toBe(1);
        expect(messages.map(message => message.module)).toEqual(messages.map(() => 'Yireo_Test3'));
        expect(messages.map(message => message.message)).toEqual(expect.arrayContaining([
            'Module "Magento_Cms" is possibly not needed in module.xml',
            'Module "Yireo_Test5" is possibly not needed in module.xml',
            'Composer requirement "magento/module-cms" possibly not needed',
            'Composer requirement "magento/framework" set to wildcard version',
        ]));

        await expectPageIsRendered(page, theme, '/');
        expect(pageErrors).toEqual([]);
    });
}
