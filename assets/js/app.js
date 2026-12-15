// Small page helpers. No libraries except Chart.js on chart pages.

// Ask before buttons marked data-confirm="message".
document.addEventListener('submit', function (ev) {
  var btn = ev.submitter;
  var msg = (btn && btn.dataset.confirm) || ev.target.dataset.confirm;
  if (msg && !confirm(msg)) ev.preventDefault();
});

