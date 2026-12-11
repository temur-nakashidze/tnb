import {
    createCalendar,
    destroyCalendar,
    DayGrid,
    TimeGrid,
} from "@event-calendar/core";
import "@event-calendar/core/index.css";

document.addEventListener("alpine:init", () => {
    Alpine.data("eventCalendar", () => {
        let ec;

        return {
            init() {
                const filter = this.$refs.filter;

                filter.addEventListener("change", (e) => {
                    console.log("selected:", e.target.value);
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
                    events: [
                        {
                            id: 1,
                            title: "Test event",
                            start: new Date(),
                            end: new Date(Date.now() + 60 * 60 * 1000),
                        },
                    ],
                });
            },
            destroy() {
                destroyCalendar(ec);
            },
        };
    });
});
