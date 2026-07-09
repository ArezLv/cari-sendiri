
    document.addEventListener('DOMContentLoaded', () => {
        const btnTotalSemua = document.getElementById('btnTotalSemua');
        const dropdownTotalSemua = document.getElementById('dropdownTotalSemua');

        if (btnTotalSemua && dropdownTotalSemua) {
            btnTotalSemua.addEventListener('click', (e) => {
                e.stopPropagation();
                dropdownTotalSemua.classList.toggle('hidden');
            });

            // Close when clicking outside
            document.addEventListener('click', (e) => {
                if (!btnTotalSemua.contains(e.target) && !dropdownTotalSemua.contains(e.target)) {
                    dropdownTotalSemua.classList.add('hidden');
                }
            });
        }
    });

