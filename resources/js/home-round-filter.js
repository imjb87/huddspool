export function homeRoundFilter() {
    return {
        roundFilter: 'all',

        init() {
            const filters = JSON.parse(this.$el.dataset.roundFilters || '[]');

            try {
                const saved = localStorage.getItem('huddspool.home.roundFilter');

                if (filters.includes(saved)) {
                    this.roundFilter = saved;
                }
            } catch {
                // Filtering still works when browser storage is unavailable.
            }

            this.$watch('roundFilter', (value) => {
                try {
                    localStorage.setItem('huddspool.home.roundFilter', value);
                } catch {
                    // Browser storage is optional.
                }
            });
        },
    };
}
