/* search.js — Real-time table row filtering */

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-search-table]').forEach(input => {
    const tableId = input.dataset.searchTable;
    const table = document.getElementById(tableId);
    if (!table) return;

    input.addEventListener('keyup', () => {
      const query = input.value.trim().toLowerCase();
      const rows = table.querySelectorAll('tbody tr');

      rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(query) ? '' : 'none';
      });

      // Show "no results" row if all hidden
      let allHidden = [...rows].every(r => r.style.display === 'none');
      let noResultRow = table.querySelector('.no-results-row');

      if (allHidden && query) {
        if (!noResultRow) {
          const cols = table.querySelector('thead tr')?.children.length || 4;
          noResultRow = document.createElement('tr');
          noResultRow.className = 'no-results-row';
          noResultRow.innerHTML = `<td colspan="${cols}" style="text-align:center;color:#6c757d;padding:20px;">No matching records found.</td>`;
          table.querySelector('tbody').appendChild(noResultRow);
        }
        noResultRow.style.display = '';
      } else if (noResultRow) {
        noResultRow.style.display = 'none';
      }
    });
  });
});
