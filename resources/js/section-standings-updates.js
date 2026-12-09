export function sectionStandingsUpdates(sectionId) {
    return {
        echo: null,
        channel: null,
        destroyed: false,
        refreshTimer: null,

        async init() {
            try {
                const echo = await window.ensureEcho?.();

                if (!echo || this.destroyed) {
                    return;
                }

                this.echo = echo;
                this.channel = echo.channel('section-standings.' + sectionId);
                this.channel.listen('.section-standings.changed', () => {
                    clearTimeout(this.refreshTimer);
                    this.refreshTimer = setTimeout(() => {
                        if (!this.destroyed && document.visibilityState === 'visible') {
                            this.$wire.$refresh();
                        }
                    }, 200);
                });
            } catch {
                // Visible-table polling remains available when broadcasting is unavailable.
            }
        },

        destroy() {
            this.destroyed = true;
            clearTimeout(this.refreshTimer);
            this.echo?.leaveChannel('section-standings.' + sectionId);
        },
    };
}
