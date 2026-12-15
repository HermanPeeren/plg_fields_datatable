import { defineConfig } from 'cypress';

/**
 * Cypress runs against a real Joomla with the plugin installed: whether the field type is offered, and
 * how the editor and the site show a table, is something only
 * Joomla itself can answer.
 *
 * The site and the login come from `cypress.env.json`, which is git-ignored.
 * Copy `cypress.env.json.dist` and fill it in.
 */
export default defineConfig({
  e2e: {
    // Overridden by `baseUrl` in cypress.env.json.
    baseUrl: 'http://localhost/plg_fields_datatable/joomla',
    supportFile: 'tests/cypress/support/e2e.js',
    specPattern: 'tests/cypress/e2e/**/*.cy.js',
    video: false,
    screenshotOnRunFailure: true,
    screenshotsFolder: 'tests/cypress/screenshots',
    downloadsFolder: 'tests/cypress/downloads',

    setupNodeEvents(on, config) {
      // Headless Electron opens a 1280x720 window, which cuts the 1280x900 viewport of the specs off
      // at 720 pixels: the editor screenshot would lose its toolbar. Give the window room.
      on('before:browser:launch', (browser, launchOptions) => {
        if (browser.name === 'electron' && browser.isHeadless) {
          launchOptions.preferences.width = 1400;
          launchOptions.preferences.height = 1100;
        }

        return launchOptions;
      });

      if (config.env.baseUrl) {
        config.baseUrl = config.env.baseUrl;
      }

      if (!config.env.adminUser || !config.env.adminPassword) {
        throw new Error(
          'cypress.env.json needs adminUser and adminPassword. Copy cypress.env.json.dist and fill it in.',
        );
      }

      return config;
    },
  },
});
