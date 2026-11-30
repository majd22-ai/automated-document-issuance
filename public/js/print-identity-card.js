const printButton = document.getElementById('print-identity-card');
if (printButton) {
  printButton.hidden = false;
  printButton.addEventListener('click', () => window.print());
}
