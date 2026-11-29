import {test, defineExtensionCheckerTestsTests} from '@yireo-extensioncheckertests/extension-checker-tests';

/**
 * Checks the Luma storefront and the scan of the fixture modules
 *
 * See extension-checker-tests-hyva-test.spec.ts for Hyva
 */
test.describe('Extension checker tests (Luma)', function () {
    defineExtensionCheckerTestsTests('luma');
});
