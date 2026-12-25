import {
    createCalendar,
    destroyCalendar,
    DayGrid,
    TimeGrid,
} from "@event-calendar/core";
import "@event-calendar/core/index.css";

document.addEventListener("alpine:init", () => {
    Alpine.data("eventCalendar", (initialEvents = []) => {
        let ec;

        return {
            events: initialEvents,
            init() {
                const filter = this.$refs.filter;

                filter.addEventListener("change", (e) => {
                    this.statusFilter = e.target.value;
                    this.refreshEvents();
                });

                ec = createCalendar(this.$refs.calendar, [DayGrid, TimeGrid], {
                    view: "timeGridWeek",
                    slotMinTime: "08:00:00",
                    slotMaxTime: "20:00:00",
                    allDaySlot: false,
                    slotHeight: 30,
                    customButtons: {
                        filter: { content: { domNodes: [filter] } },
                    },
                    headerToolbar: {
                        start: "prev,next today",
                        center: "title",
                        end: "filter dayGridMonth,timeGridWeek,timeGridDay",
                    },
                    buttonText: {
                        today: "Today",
                        dayGridMonth: "Month",
                        timeGridWeek: "Week",
                        timeGridDay: "Day",
                    },
                    initialEvents: this.events,
                    dateClick: (info) => {
                        const date = info.dateStr;
                        const time = info.date.toTimeString().slice(0, 5);
                        this.$dispatch('set-quick-create', { date, time });
                        this.$dispatch('open-create-appointment');
                    },
                    eventClick: (info) => {
                        const url = info.event.extendedProps?.url;
                        if (url) {
                            window.location.href = url;
                        }
                    },
                });
            },
            refreshEvents() {
                if (ec) {
                    ec.removeAllEvents();
                    // Events are re-fetched by Livewire on statusFilter change
                }
            },
            destroy() {
                destroyCalendar(ec);
            },
        };
    });
});
