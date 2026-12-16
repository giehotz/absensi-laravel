@if($hasTeachingRestrictions ?? false)
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const classSelect = document.getElementById('classSelect');
        const subjectSelect = document.getElementById('subjectSelect');
        const scheduleSelect = document.getElementById('scheduleSelect');
        if (!classSelect || !subjectSelect) return;

        const assignmentMap = @json($assignmentMap ?? []);

        function syncSubjectsForSelectedClass() {
            const classId = classSelect.value;
            const allowedIds = classId && Array.isArray(assignmentMap[classId])
                ? assignmentMap[classId].map(String)
                : null;

            Array.from(subjectSelect.options).forEach((opt) => {
                if (!opt.value) return;
                const isAllowed = allowedIds === null || allowedIds.includes(String(opt.value));
                opt.hidden = !isAllowed;
                opt.disabled = !isAllowed;
            });

            if (allowedIds !== null && subjectSelect.value && !allowedIds.includes(String(subjectSelect.value))) {
                subjectSelect.value = '';
            }
        }

        classSelect.addEventListener('change', syncSubjectsForSelectedClass);
        scheduleSelect?.addEventListener('change', syncSubjectsForSelectedClass);
        syncSubjectsForSelectedClass();
    });
</script>
@endif
