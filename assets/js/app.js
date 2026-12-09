// Small page helpers. No libraries except Chart.js on chart pages.

// Ask before buttons marked data-confirm="message".
document.addEventListener('submit', function (ev) {
  var btn = ev.submitter;
  var msg = (btn && btn.dataset.confirm) || ev.target.dataset.confirm;
  if (msg && !confirm(msg)) ev.preventDefault();
});

// Purchase order form: add another item row.
document.addEventListener('click', function (ev) {
  if (!ev.target.matches('[data-add-row]')) return;
  var body = document.querySelector(ev.target.dataset.addRow);
  var row = body.rows[0].cloneNode(true);
  row.querySelectorAll('input').forEach(function (i) { i.value = ''; });
  row.querySelectorAll('select').forEach(function (s) { s.selectedIndex = 0; });
  body.appendChild(row);
});
