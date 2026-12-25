export interface ScheduleModel {
    enabled: boolean;
    days: string[];
    timeRange: {
        enabled: boolean;
        /** "HH:MM", or null when a previous release lost the start and it is not entered yet. */
        start: string | null;
        end: string | null;
    };
}
