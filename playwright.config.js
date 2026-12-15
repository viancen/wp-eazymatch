// End-to-end tests tegen een draaiende WordPress met de plugin (zie tests/README.md).
const { defineConfig, devices } = require('@playwright/test');

module.exports = defineConfig({
	testDir: 'tests/e2e',
	timeout: 60_000,
	retries: 0,
	reporter: [['list']],
	use: {
		baseURL: process.env.EMOL_BASE_URL || 'http://wp.test:8081',
		trace: 'retain-on-failure',
		launchOptions: process.env.EMOL_HOST_MAP ? { args: [`--host-resolver-rules=${process.env.EMOL_HOST_MAP}`] } : {},
	},
	projects: [{ name: 'chromium', use: { ...devices['Desktop Chrome'] } }],
});
