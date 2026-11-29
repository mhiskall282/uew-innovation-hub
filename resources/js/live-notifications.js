/**
 * Live notification bell (Alpine component).
 *
 * Polls GET /notifications/feed and updates the count and list without a page
 * reload. Fault tolerant by design:
 *   - pauses while the tab is hidden and refreshes as soon as it is visible again
 *   - on a network or server error, waits longer each time (30s, 60s ... 5 min)
 *   - stops for good when the session has ended (401/419), so it never loops
 *   - only ever reads; marking as read still happens through normal links
 */
const MAX_DELAY_SECONDS = 300;

export default (initial) => ({
    open: false,
    unread: initial.unread,
    items: initial.items,
    announcement: '',
    delaySeconds: initial.pollSeconds,
    timer: null,
    stopped: false,

    init() {
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                this.poll();
            } else {
                this.cancel();
            }
        });
        this.schedule(initial.pollSeconds);
    },

    schedule(seconds) {
        this.cancel();
        if (!this.stopped && document.visibilityState === 'visible') {
            this.timer = setTimeout(() => this.poll(), seconds * 1000);
        }
    },

    cancel() {
        clearTimeout(this.timer);
        this.timer = null;
    },

    async poll() {
        try {
            const response = await fetch(initial.feedUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });
            if (response.status === 401 || response.status === 419) {
                this.stopped = true;
                return;
            }
            if (!response.ok) {
                throw new Error(`Feed answered ${response.status}`);
            }
            this.apply(await response.json());
            this.delaySeconds = initial.pollSeconds;
        } catch (error) {
            this.delaySeconds = Math.min(this.delaySeconds * 2, MAX_DELAY_SECONDS);
        } finally {
            this.schedule(this.delaySeconds);
        }
    },

    apply(feed) {
        if (feed.unread > this.unread) {
            const added = feed.unread - this.unread;
            this.announcement = `${added} new notification${added === 1 ? '' : 's'}`;
        }
        this.unread = feed.unread;
        this.items = feed.items;
        initial.pollSeconds = feed.next_poll_seconds ?? initial.pollSeconds;
    },

    get badge() {
        return this.unread > 99 ? '99+' : String(this.unread);
    },
});
