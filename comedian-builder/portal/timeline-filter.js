'use strict';
// Richard's bespoke timeline: instant status filtering without editing records.
(() => {
  const fieldset = document.getElementById('timeline-status-filters');
  const table = document.getElementById('timeline-records');
  if (!fieldset || !table) return;
  const published = fieldset.querySelector('input[name="show_published"]');
  const draft = fieldset.querySelector('input[name="show_draft"]');
  const count = document.getElementById('timeline-filter-count');
  if (!published || !draft) return;
  const rows = Array.from(table.querySelectorAll('tbody tr[data-status]'));
  function update() {
    let visible = 0;
    for (const row of rows) {
      const show = row.dataset.status === 'published' ? published.checked : row.dataset.status === 'draft' ? draft.checked : false;
      row.hidden = !show;
      if (show) visible += 1;
    }
    if (count) count.textContent = visible + ' of ' + rows.length + ' milestones shown';
  }
  published.addEventListener('change', update);
  draft.addEventListener('change', update);
  update();
})();
