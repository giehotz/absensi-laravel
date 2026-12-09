<script>
    window.initResponsiveTables = window.initResponsiveTables || function initResponsiveTables(root = document) {
        if (!root || typeof root.querySelectorAll !== 'function') {
            return;
        }

        const tables = root.querySelectorAll('table');
        tables.forEach((table, tableIdx) => {
            if (
                table.classList.contains('no-responsive-table')
                || table.classList.contains('attendance-responsive-table')
                || table.classList.contains('responsive-student-table')
                || table.closest('.cbt-prose, .note-editable, template, .print-only')
            ) {
                return;
            }

            const thead = table.querySelector('thead');
            if (!thead || thead.classList.contains('md:table-header-group')) {
                return;
            }

            const headRows = Array.from(thead.querySelectorAll('tr'));
            const headers = Array.from(thead.querySelectorAll('tr:first-child th'));
            if (headers.length === 0) {
                return;
            }

            const hasExplicitWideMin = Array.from(table.classList).some((cls) => {
                const match = /^min-w-\[(\d+)px\]$/.exec(cls);
                return match !== null && Number(match[1]) >= 640;
            });

            const isMatrix = table.classList.contains('table-matrix')
                || headRows.length > 1
                || thead.querySelector('[colspan], [rowspan]') !== null
                || headers.length > 10
                || hasExplicitWideMin;

            const targetWrapClass = isMatrix ? 'table-matrix-wrap' : 'responsive-table-wrap';

            if (!isMatrix) {
                headers.forEach((th, idx) => {
                    const hasCheckbox = th.querySelector('input[type="checkbox"]') !== null;
                    const rawText = (th.textContent || '').replace(/\s+/g, ' ').trim();
                    const label = hasCheckbox || rawText === '' || rawText === '✓' ? 'Pilih' : rawText;
                    table.style.setProperty(`--label-${idx + 1}`, JSON.stringify(label));
                });
            }

            const parent = table.parentElement;
            let wrap = parent;

            const alreadyWrapped = parent && (
                parent.classList.contains('responsive-table-wrap')
                || parent.classList.contains('supervisi-table-wrap')
                || parent.classList.contains('table-matrix-wrap')
            );

            const hasDecoratedCardChrome = parent && Array.from(parent.classList).some((cls) =>
                cls === 'neo-box'
                || cls === 'neo-box-sm'
                || cls === 'neo-box-lg'
                || cls === 'bg-white'
                || cls.startsWith('border')
                || cls.startsWith('shadow')
            );

            const canReuseParent = alreadyWrapped || (
                parent
                && (parent.classList.contains('overflow-x-auto') || parent.classList.contains('overflow-auto'))
                && parent.children.length === 1
                && !hasDecoratedCardChrome
            );

            if (!canReuseParent) {
                wrap = document.createElement('div');
                parent?.insertBefore(wrap, table);
                wrap.appendChild(table);
            }

            if (isMatrix) {
                wrap.classList.remove('responsive-table-wrap', 'supervisi-table-wrap');
                wrap.classList.add('table-matrix-wrap');
            } else if (!wrap.classList.contains('supervisi-table-wrap')) {
                wrap.classList.add(targetWrapClass);
            }

            if (table.closest('dialog') || table.classList.contains('table-compact')) {
                wrap.classList.add('is-compact-table-wrap');
            }

            if (!wrap.hasAttribute('tabindex')) {
                wrap.setAttribute('tabindex', '0');
            }
            if (!wrap.hasAttribute('role')) {
                wrap.setAttribute('role', 'region');
            }
            if (!wrap.hasAttribute('aria-label') && !wrap.hasAttribute('aria-labelledby')) {
                const captionText = table.querySelector('caption')?.textContent?.trim();
                const nearestHeading = table.closest('.bg-white, .neo-box, section, div')?.querySelector('h1, h2, h3')?.textContent?.trim();
                wrap.setAttribute('aria-label', captionText || nearestHeading || `Tabel Data ${tableIdx + 1}`);
            }
        });
    };

    document.addEventListener('DOMContentLoaded', () => {
        window.initResponsiveTables(document);
    });
</script>
