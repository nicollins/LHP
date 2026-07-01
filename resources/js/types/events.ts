export interface EventImage {
    url: string;
    alt: string;
}

export interface EventLocation {
    city: string;
    country: string;
    label: string;
    latitude: number;
    longitude: number;
}

export interface EventCoordinates {
    latitude: number | null;
    longitude: number | null;
}

export interface EventListItem {
    id: string;
    title: string;
    description: string;
    type: string;
    status: string;
    starts_at: string | null;
    ends_at: string | null;
    location: EventLocation | null;
    coordinates: EventCoordinates;
    venue: string | null;
    price: number | null;
    currency: string;
    images: EventImage[];
    attendees_count?: number;
}

export interface EventAttendee {
    id: string;
    name: string;
    email: string;
    status: string;
    registered_at: string | null;
}

export interface EventDetail extends EventListItem {
    organizer: { name: string | null; verified: boolean };
    capacity: number | null;
    tags: string[];
    attendees: EventAttendee[];
    attendees_count: number;
}

export interface EventFilters {
    status: string | null;
    type: string | null;
    city: string | null;
    from: string | null;
    to: string | null;
    direction: string;
}

export interface FilterOptions {
    statuses: string[];
    types: string[];
    cities: { value: string; label: string }[];
}

export interface FeedMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

export interface FeedPage {
    data: EventListItem[];
    meta: FeedMeta;
}
