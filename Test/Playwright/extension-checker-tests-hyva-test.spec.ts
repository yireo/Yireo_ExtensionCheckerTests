import {test, defineExtensionCheckerTestsTests} from '@yireo-extensioncheckertests/extension-checker-tests';

/**
 * Checks the Hyva storefront and the scan of the fixture modules
 *
 * See extension-checker-tests-test.spec.ts for Luma
 */
test.describe('Extension checker tests (Hyva)', function () {
    defineExtensionCheckerTestsTests('hyva');
});
