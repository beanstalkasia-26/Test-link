import { useEffect, useState } from 'react';
import Icon from '../../../components/Icon';
import { Pagination } from '../../../components/site/Common';
import { FilterTabs, visit } from '../../../components/site/Filters';
import Layout from '../../../components/site/Layout';
import ListingShell from '../../../components/site/ListingShell';
import { Media } from '../../../components/ResponsiveImage';
import SmartLink from '../../../components/SmartLink';

// A filter panel that folds away; closed at first on narrow screens so the events come into view.
function FilterBox({ title, active, children }) {
    const [open, setOpen] = useState(true);
    useEffect(() => {
        if (!active && window.matchMedia('(max-width: 991.98px)').matches) setOpen(false);
    }, []);

    return (
        <details className="nt-event-filter" open={open} onToggle={(e) => setOpen(e.currentTarget.open)}>
            <summary>
                {title}
                <Icon name="chevronDown" strokeWidth={1.6} />
            </summary>
            <div className="nt-event-filter__body">{children}</div>
        </details>
    );
}

function EventRow({ event }) {
    return (
        <li className="nt-event-row">
            <Media image={event.image} sizes="(min-width: 992px) 20rem, 90vw" alt="" className="nt-event-row__media" />
            <div className="nt-event-row__body">
                <h2>{event.url ? <SmartLink href={event.url} className="stretched-link">{event.title}</SmartLink> : event.title}</h2>
                <p className="nt-event-row__subtitle">{event.subtitle || 'SAMPLE – Speaker or event subtitle'}</p>
                {event.summary ? <p className="nt-event-row__summary">{event.summary}</p> : null}
                <ul className="nt-meta-list nt-meta-list--row">
                    {event.date ? <li><Icon name="calendar" strokeWidth={1.6} /><time dateTime={event.datetime}>{event.date}</time></li> : null}
                    {event.venue ? <li><Icon name="pin" strokeWidth={1.6} />{event.venue}</li> : null}
                    {event.time ? <li><Icon name="clock" strokeWidth={1.6} />{event.time}</li> : null}
                </ul>
                {event.url ? (
                    <SmartLink href={event.registration_url || event.url} className="nt-btn nt-btn--primary">
                        Register now<span className="visually-hidden"> for {event.title}</span>
                    </SmartLink>
                ) : (
                    <span className="nt-btn nt-btn--primary" aria-disabled="true">Register now</span>
                )}
            </div>
        </li>
    );
}

export default function EventsIndex({ title, sections, breadcrumbs, categories, category, events, units, filters }) {
    const apply = (params) => visit('/events', { category, ...filters, ...params, page: undefined });
    const selected = filters.units ?? [];
    const toggle = (value) => apply({ units: selected.includes(value) ? selected.filter((v) => v !== value) : [...selected, value] });
    const filtered = selected.length > 0 || filters.from || filters.to;
    const label = categories[category] ?? 'Event';
    // A type with nothing scheduled yet shows a marked example.
    const sample = {
        id: 'sample', title: `SAMPLE – ${label} title`, subtitle: 'SAMPLE – Speaker or event subtitle',
        summary: 'SAMPLE – replace with a short description of this event once it is scheduled.',
        date: 'SAMPLE – Date', venue: 'SAMPLE – Venue', time: 'SAMPLE – Time', image: null,
    };

    return (
        <ListingShell title={title} sections={sections} breadcrumbs={breadcrumbs} bare>
            <div className="nt-events-tabs">
                <div className="container">
                    <FilterTabs label="Event type" items={Object.entries(categories)} active={category} href={(key) => `/events?category=${key}`} />
                </div>
            </div>
            <section className="nt-section nt-events">
                <div className="container nt-events__layout">
                    <aside aria-label="Filters">
                        <FilterBox title="Schools" active={selected.length > 0}>
                            <ul className="nt-event-filter__list list-unstyled m-0">
                                {Object.entries(units).map(([value, name]) => (
                                    <li key={value}>
                                        <label>
                                            <span>{name}</span>
                                            <input type="checkbox" className="form-check-input" checked={selected.includes(String(value))} onChange={() => toggle(String(value))} />
                                        </label>
                                    </li>
                                ))}
                            </ul>
                        </FilterBox>
                        <FilterBox title="Dates" active={Boolean(filters.from || filters.to)}>
                            <label className="nt-event-filter__label" htmlFor="ev-from">From</label>
                            <input id="ev-from" type="date" className="form-control" value={filters.from ?? ''} onChange={(e) => apply({ from: e.target.value || undefined })} />
                            <label className="nt-event-filter__label" htmlFor="ev-to">To</label>
                            <input id="ev-to" type="date" className="form-control" value={filters.to ?? ''} onChange={(e) => apply({ to: e.target.value || undefined })} />
                        </FilterBox>
                    </aside>
                    <div>
                        <p className="visually-hidden" role="status">{events.total} events</p>
                        {events.data.length || !filtered ? (
                            <ul className="nt-event-rows list-unstyled">
                                {(events.data.length ? events.data : [sample]).map((event) => <EventRow key={event.id} event={event} />)}
                            </ul>
                        ) : (
                            <p className="nt-empty">There are no {label.toLowerCase()} events for these filters.</p>
                        )}
                        <Pagination meta={events} />
                    </div>
                </div>
            </section>
        </ListingShell>
    );
}

EventsIndex.layout = (page) => <Layout>{page}</Layout>;
