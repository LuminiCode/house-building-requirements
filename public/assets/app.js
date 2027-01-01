// Small conveniences. The application also works without JavaScript.
(function () {
  // Make whole table rows clickable
  document.querySelectorAll('tr[data-href]').forEach(function (tr) {
    tr.addEventListener('click', function (e) {
      if (e.target.closest('a, button, input, select')) return;
      window.location = tr.dataset.href;
    });
  });

  var maske = document.getElementById('maske');
  if (!maske) return;  // everything below is only for the edit form

  // Warn before leaving with unsaved changes
  var geaendert = false;
  maske.addEventListener('input', function () { geaendert = true; });
  maske.addEventListener('change', function () { geaendert = true; });
  maske.addEventListener('submit', function () { geaendert = false; });
  window.addEventListener('beforeunload', function (e) {
    if (geaendert) { e.preventDefault(); e.returnValue = ''; }
  });
  document.querySelectorAll('a[data-nav]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      if (a.classList.contains('aus')) { e.preventDefault(); return; }
      if (geaendert && !confirm('Es gibt ungespeicherte Änderungen. Trotzdem wechseln?')) { e.preventDefault(); return; }
      geaendert = false;
    });
  });

  // Arrow keys left/right: previous/next (not while typing in a field)
  document.addEventListener('keydown', function (e) {
    if (e.altKey || e.ctrlKey || e.metaKey || e.shiftKey) return;
    if (e.target.closest('input, textarea, select, [contenteditable]')) return;
    var ziel = e.key === 'ArrowLeft' ? document.getElementById('nav-vor')
             : e.key === 'ArrowRight' ? document.getElementById('nav-nach') : null;
    if (ziel && !ziel.classList.contains('aus')) { e.preventDefault(); ziel.click(); }
  });

  // Suggest a recipient for the selected section (only if none is selected yet)
  var abschnitt = document.getElementById('abschnitt_id');
  var istNeu = maske.dataset.id === '0';
  var kennungBox = document.getElementById('kennung_neu_box');
  abschnitt.addEventListener('change', function () {
    var opt = abschnitt.options[abschnitt.selectedIndex];
    var vorschlag = opt ? opt.dataset.vorschlag : '';
    var haken = maske.querySelectorAll('input[name="adressaten[]"]');
    var keinerGewaehlt = Array.prototype.every.call(haken, function (h) { return !h.checked; });
    if (istNeu && vorschlag && keinerGewaehlt) {
      haken.forEach(function (h) { if (h.value === vorschlag) h.checked = true; });
    }
    if (kennungBox) kennungBox.hidden = abschnitt.value === abschnitt.dataset.alt && kennungBox.dataset.passt === '1';
  });

  // Show similar requirements while typing (0.4 s after the last key)
  var text = document.getElementById('text');
  var box = document.getElementById('aehnliche');
  var timer;
  function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }
  text.addEventListener('input', function () {
    clearTimeout(timer);
    timer = setTimeout(function () {
      fetch('similar.php?id=' + maske.dataset.id + '&text=' + encodeURIComponent(text.value))
        .then(function (r) { return r.json(); })
        .then(function (liste) {
          if (!liste.length) { box.hidden = true; return; }
          box.innerHTML = '<b>Ähnliche Anforderungen:</b><ul>' + liste.map(function (t) {
            return '<li><a href="edit.php?id=' + t.id + '" target="_blank">' + esc(t.kennung) + '</a> (' +
              Math.round(t.wert * 100) + ' %): ' + esc(t.text) + '</li>';
          }).join('') + '</ul>';
          box.hidden = false;
        }).catch(function () {});
    }, 400);
  });
})();
