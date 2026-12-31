document.querySelectorAll('.ohb-matrix').forEach(matrix => {
    const search = matrix.querySelector('input[type="search"]');
    const tables = Array.from(matrix.querySelectorAll('table'), table => ({
        table,
        rows: Array.from(table.querySelectorAll('tbody tr'), row => ({
            row,
            text: row.textContent.toLowerCase()
        }))
    }));

    function filter() {
        const words = search.value.trim().toLowerCase().split(/\s+/);
        let total = 0;
        tables.forEach(({table, rows}) => {
            let matches = 0;
            rows.forEach(({row, text}) => {
                row.hidden = !words.every(word => text.includes(word));
                if (!row.hidden) matches++;
            });
            table.hidden = !matches;
            total += matches;
        });
        matrix.querySelector('.ohb-count').textContent = !words[0] ? '' :
            total === 0 ? 'No matches. Try another name or version.' :
            total === 1 ? '1 match' : total + ' matches';
    }

    search.hidden = false;
    search.addEventListener('input', filter);
    filter();
});
