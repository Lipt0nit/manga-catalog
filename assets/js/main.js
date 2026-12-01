document.addEventListener('DOMContentLoaded', function () {
    const cards = document.querySelectorAll('.manga-card');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'all 0.4s ease';

        setTimeout(() => {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });

    const deleteButtons = document.querySelectorAll('.delete-btn');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function (event) {
            const title = this.getAttribute('data-title');
            const confirmed = confirm(`Are you sure you want to delete "${title}"?`);
            if (!confirmed) {
                event.preventDefault();
            }
        });
    });

    const selectAll = document.querySelector('#select-all');
    if (selectAll) {
        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.row-select').forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
        });
    }
});
