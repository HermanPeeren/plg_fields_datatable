import './commands';

/*
 * Screenshots for the documentation are always in light mode. Atum follows the OS colour scheme, so
 * tell the browser that the OS prefers light, before every test (Chromium-based browsers only).
 */
beforeEach(() => {
  if (Cypress.isBrowser({ family: 'chromium' })) {
    cy.wrap(
      Cypress.automation('remote:debugger:protocol', {
        command: 'Emulation.setEmulatedMedia',
        params: { features: [{ name: 'prefers-color-scheme', value: 'light' }] },
      }),
      { log: false },
    );
  }
});
