/*
 * E-Tounsi — workspace tables.
 * On small screens the tables are shown as stacked cards (workspace.css).
 * Each cell gets the text of its column header as data-label so the card
 * can show "Statut · Livré". Presentation only: no markup, name or event
 * that validation.js / main.js rely on is touched.
 */
(() => {
    'use strict';
    document.querySelectorAll('.workspace-content table').forEach((table) => {
        const heads = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
        if (!heads.length) return;
        table.querySelectorAll('tbody tr').forEach((row) => {
            [...row.children].forEach((cell, i) => {
                if (cell.hasAttribute('colspan')) return;
                if (heads[i]) cell.dataset.label = heads[i];
                if (!cell.textContent.trim() && !cell.querySelector('form, a, button')) cell.classList.add('is-empty');
            });
        });
    });
})();
