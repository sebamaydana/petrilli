<style>
    /* Titulo del mes en mayusculas (Guava) */
    [data-calendar] .ec-title,
    [data-calendar] .ec-toolbar .ec-title,
    [data-calendar] .ec-toolbar h2 {
        text-transform: uppercase !important;
    }

    /* Títulos de turnos completos en la vista mensual (vkurko dayGrid) */
    .ec-day-grid .ec-event {
        height: auto !important;
        align-items: flex-start;
        overflow: visible;
    }

    .ec-day-grid .ec-event-body {
        display: flex;
        flex-direction: column !important;
        height: auto !important;
        overflow: visible;
        min-width: 0;
    }

    .ec-day-grid .ec-event-title {
        white-space: normal !important;
        overflow: visible !important;
        text-overflow: unset !important;
        overflow-wrap: anywhere;
        min-height: 0;
    }

    .ec-day-grid .ec-event-time {
        overflow: visible;
        text-overflow: unset;
    }

    .ec-day-grid .ec-uniform .ec-content {
        overflow: visible;
    }

    .ec-day-grid .ec-uniform .ec-days {
        flex: 1 1 auto;
        min-height: min-content;
    }

    .turnos-calendar-header {
        display: flex;
        align-items: flex-end;
        gap: 0.75rem;
    }

    .turnos-calendar-sucursal {
        width: 14rem;
    }

    .turnos-calendar-sucursal .fi-sc-form,
    .turnos-calendar-sucursal .fi-sc,
    .turnos-calendar-sucursal .fi-fo-field {
        margin: 0;
    }
</style>
