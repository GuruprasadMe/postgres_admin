/**
 * PgsqlMyAdmin - Client-side Application JavaScript
 */

document.addEventListener('DOMContentLoaded', function () {

    // ---- Session Timeout Timer ----
    const timerEl = document.getElementById('session-timer');
    const timeoutMeta = document.querySelector('meta[name="session-timeout"]');
    let sessionTimeRemaining = timeoutMeta ? parseInt(timeoutMeta.content, 10) : 1800;

    if (timerEl && sessionTimeRemaining > 0) {
        const timerInterval = setInterval(function () {
            sessionTimeRemaining--;

            if (sessionTimeRemaining <= 0) {
                clearInterval(timerInterval);
                window.location.href = '/phppgadmin/pages/login.php?timeout=1';
                return;
            }

            const mins = Math.floor(sessionTimeRemaining / 60);
            const secs = sessionTimeRemaining % 60;
            timerEl.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');

            // Show warning at 2 minutes
            if (sessionTimeRemaining === 120) {
                const modal = document.getElementById('sessionTimeoutModal');
                if (modal) {
                    new bootstrap.Modal(modal).show();
                }
            }

            // Update countdown in modal
            const countdownEl = document.getElementById('timeout-countdown');
            if (countdownEl && sessionTimeRemaining <= 120) {
                countdownEl.textContent = sessionTimeRemaining;
            }
        }, 1000);
    }

    // Extend session button
    document.getElementById('extend-session')?.addEventListener('click', function () {
        fetch('/phppgadmin/ajax/execute_query.php', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'sql=SELECT+1&csrf_token=' + encodeURIComponent(
                document.querySelector('meta[name="csrf-token"]')?.content || ''
            ),
        }).then(function () {
            sessionTimeRemaining = parseInt(timeoutMeta?.content || '1800', 10);
            bootstrap.Modal.getInstance(document.getElementById('sessionTimeoutModal'))?.hide();
        });
    });

    // ---- Sidebar Toggle ----
    document.getElementById('navbar-sidebar-toggle')?.addEventListener('click', function () {
        document.querySelector('.main-wrapper')?.classList.toggle('sidebar-collapsed');
        localStorage.setItem('sidebar-collapsed',
            document.querySelector('.main-wrapper')?.classList.contains('sidebar-collapsed') ? '1' : '0'
        );
    });

    // Restore sidebar state
    if (localStorage.getItem('sidebar-collapsed') === '1') {
        document.querySelector('.main-wrapper')?.classList.add('sidebar-collapsed');
    }

    // ---- CodeMirror SQL Editor ----
    const sqlTextarea = document.getElementById('sql-editor');
    if (sqlTextarea) {
        const editorFontSize = parseInt(
            document.querySelector('meta[name="editor-font-size"]')?.content || '14', 10
        );

        const editor = CodeMirror(function (elt) {
            sqlTextarea.parentNode.insertBefore(elt, sqlTextarea);
        }, {
            value: sqlTextarea.value,
            mode: 'text/x-pgsql',
            theme: document.documentElement.dataset.bsTheme === 'dark' ? 'dracula' : 'default',
            lineNumbers: true,
            lineWrapping: true,
            matchBrackets: true,
            autofocus: true,
            indentWithTabs: false,
            tabSize: 4,
            extraKeys: {
                'Ctrl-Enter': function () {
                    sqlTextarea.value = editor.getValue();
                    document.getElementById('sqlForm')?.submit();
                },
                'Ctrl-Space': 'autocomplete',
            },
            hintOptions: {
                completeSingle: false,
            },
        });

        editor.getWrapperElement().style.fontSize = editorFontSize + 'px';
        editor.setSize(null, '200px');

        // Sync editor value to textarea before submit
        document.getElementById('sqlForm')?.addEventListener('submit', function () {
            sqlTextarea.value = editor.getValue();
        });

        // Clear button
        document.getElementById('clearSql')?.addEventListener('click', function () {
            editor.setValue('');
            editor.focus();
        });

        // Format button (basic formatting)
        document.getElementById('formatSql')?.addEventListener('click', function () {
            let sql = editor.getValue();
            // Basic SQL formatting
            const keywords = ['SELECT', 'FROM', 'WHERE', 'AND', 'OR', 'JOIN', 'LEFT JOIN',
                'RIGHT JOIN', 'INNER JOIN', 'OUTER JOIN', 'ON', 'GROUP BY', 'ORDER BY',
                'HAVING', 'LIMIT', 'OFFSET', 'INSERT INTO', 'VALUES', 'UPDATE', 'SET',
                'DELETE FROM', 'CREATE TABLE', 'ALTER TABLE', 'DROP TABLE', 'UNION',
                'UNION ALL', 'AS', 'IN', 'NOT IN', 'EXISTS', 'CASE', 'WHEN', 'THEN',
                'ELSE', 'END', 'BETWEEN'];

            keywords.forEach(function (kw) {
                const regex = new RegExp('\\b' + kw.replace(' ', '\\s+') + '\\b', 'gi');
                sql = sql.replace(regex, '\n' + kw);
            });

            // Clean up multiple newlines
            sql = sql.replace(/\n{3,}/g, '\n\n').trim();
            editor.setValue(sql);
        });

        // Click on query history to load into editor
        document.querySelectorAll('.query-history-row').forEach(function (row) {
            row.style.cursor = 'pointer';
            row.addEventListener('click', function () {
                editor.setValue(this.dataset.query);
                window.scrollTo(0, 0);
                editor.focus();
            });
        });

        // Load autocomplete data
        fetch('/phppgadmin/ajax/autocomplete.php')
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.tables || data.columns) {
                    const tables = {};
                    if (data.tables) {
                        data.tables.forEach(function (t) { tables[t.name] = []; });
                    }
                    if (data.columns) {
                        data.columns.forEach(function (c) {
                            if (tables[c.table_name]) {
                                tables[c.table_name].push(c.name);
                            }
                        });
                    }
                    editor.options.hintOptions.tables = tables;
                }
            })
            .catch(function () { /* silently fail */ });
    }

    // ---- Copy Results as CSV ----
    document.getElementById('copyResults')?.addEventListener('click', function () {
        const table = document.getElementById('resultsTable');
        if (!table) return;

        let csv = '';
        const rows = table.querySelectorAll('tr');
        rows.forEach(function (row) {
            const cols = row.querySelectorAll('th, td');
            const rowData = [];
            cols.forEach(function (col, i) {
                if (i === 0 && col.textContent.trim() === '#') return; // Skip row number header
                if (i === 0) return; // Skip row numbers
                let text = col.textContent.trim();
                if (text.includes(',') || text.includes('"') || text.includes('\n')) {
                    text = '"' + text.replace(/"/g, '""') + '"';
                }
                rowData.push(text);
            });
            csv += rowData.join(',') + '\n';
        });

        navigator.clipboard.writeText(csv).then(function () {
            const btn = document.getElementById('copyResults');
            btn.innerHTML = '<i class="bi bi-check me-1"></i> Copied!';
            setTimeout(function () {
                btn.innerHTML = '<i class="bi bi-clipboard me-1"></i> Copy';
            }, 2000);
        });
    });

    // ---- Create Table: Add Column ----
    let columnCount = 1;
    document.getElementById('addColumn')?.addEventListener('click', function () {
        const tbody = document.querySelector('#columnsTable tbody');
        if (!tbody) return;

        const typeOptions = ['VARCHAR', 'TEXT', 'INTEGER', 'BIGINT', 'SMALLINT', 'SERIAL',
            'BIGSERIAL', 'BOOLEAN', 'DATE', 'TIMESTAMP', 'TIMESTAMPTZ', 'NUMERIC', 'REAL',
            'DOUBLE PRECISION', 'UUID', 'JSON', 'JSONB', 'BYTEA', 'INET', 'CIDR', 'MACADDR']
            .map(function (t) { return '<option value="' + t + '">' + t + '</option>'; })
            .join('');

        const row = document.createElement('tr');
        row.innerHTML = `
            <td><input type="text" class="form-control form-control-sm" name="columns[${columnCount}][name]"></td>
            <td><select class="form-select form-select-sm" name="columns[${columnCount}][type]">${typeOptions}</select></td>
            <td><input type="number" class="form-control form-control-sm" name="columns[${columnCount}][length]" style="width: 80px;"></td>
            <td class="text-center"><input type="checkbox" name="columns[${columnCount}][notnull]"></td>
            <td><input type="text" class="form-control form-control-sm" name="columns[${columnCount}][default]" style="width: 120px;"></td>
            <td class="text-center"><input type="checkbox" name="columns[${columnCount}][primary]"></td>
            <td><button type="button" class="btn btn-outline-danger btn-xs remove-column"><i class="bi bi-x"></i></button></td>
        `;
        tbody.appendChild(row);
        columnCount++;
    });

    // Remove column row
    document.addEventListener('click', function (e) {
        if (e.target.closest('.remove-column')) {
            e.target.closest('tr')?.remove();
        }
    });

    // ---- Select All Tables Checkbox ----
    document.getElementById('selectAllTables')?.addEventListener('change', function () {
        document.querySelectorAll('.table-checkbox').forEach(function (cb) {
            cb.checked = this.checked;
        }.bind(this));
    });

    // ---- Confirm Modal ----
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            e.preventDefault();
            const message = this.dataset.confirm;
            document.getElementById('confirm-message').textContent = message;

            const modal = new bootstrap.Modal(document.getElementById('confirmModal'));
            const confirmBtn = document.getElementById('confirm-action');

            confirmBtn.onclick = function () {
                modal.hide();
                if (el.tagName === 'A') {
                    window.location.href = el.href;
                } else if (el.closest('form')) {
                    el.closest('form').submit();
                }
            };

            modal.show();
        });
    });

    // ---- Tooltips ----
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[title]'));
    tooltipTriggerList.forEach(function (el) {
        if (el.closest('.tooltip')) return;
        new bootstrap.Tooltip(el, { trigger: 'hover', delay: { show: 500, hide: 0 } });
    });
});
