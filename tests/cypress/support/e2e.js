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

/*
 * Joomla's templates cross-fade from one page to the next (a CSS view transition). A screenshot
 * taken during that fade shows the previous page through the new one, so skip the transition, on
 * the page that is left and on the page that is shown.
 */
Cypress.on('window:before:load', (win) => {
  const skip = (event) => event.viewTransition?.skipTransition();

  win.addEventListener('pageswap', skip);
  win.addEventListener('pagereveal', skip);
});
