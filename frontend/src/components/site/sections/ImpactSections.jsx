import { useEffect, useState } from 'react';
import Icon, { ArrowDot } from '../../Icon';
import { Media } from '../../ResponsiveImage';
import SmartLink from '../../SmartLink';
import { Cta, RichText, SectionHeading } from '../Common';

// Several initiatives in one column, with their names listed beside them.
export function Projects({ data }) {
    const items = data.items ?? [];
    const [current, setCurrent] = useState(0);

    useEffect(() => {
        const update = () => {
            let reached = 0;
            items.forEach((item, i) => {
                if ((document.getElementById(item.anchor || `project-${i}`)?.getBoundingClientRect().top ?? Infinity) < 220) reached = i;
            });
            setCurrent(reached);
        };
        update();
        window.addEventListener('scroll', update, { passive: true });
        return () => window.removeEventListener('scroll', update);
    }, [items.length]);

    if (!items.length) return null;

    return (
        <section className="nt-section nt-projects">
            <div className="container nt-projects__grid">
                <aside>
                    <nav className="nt-projects__nav" aria-label={data.list_label || 'Projects'}>
                        <p>{data.list_label || 'Projects'}</p>
                        <ul className="list-unstyled m-0">
                            {items.map((item, i) => (
                                <li key={i}>
                                    <a href={`#${item.anchor || `project-${i}`}`} aria-current={i === current ? 'true' : undefined}>{item.title}</a>
                                </li>
                            ))}
                        </ul>
                    </nav>
                </aside>
                <div className="nt-projects__list">
                    {items.map((item, i) => (
                        <article key={i} id={item.anchor || `project-${i}`} className="nt-projects__item">
                            <h2>{item.title}</h2>
                            {item.image ? <Media image={item.image} sizes="(min-width: 992px) 60rem, 100vw" alt="" className="nt-projects__media" /> : null}
                            <RichText html={item.body} className="nt-projects__text" />
                            {item.aims?.length ? (
                                <>
                                    {item.aims_heading ? <h3>{item.aims_heading}</h3> : null}
                                    <ul className="nt-projects__aims list-unstyled">
                                        {item.aims.map((aim, a) => (
                                            <li key={a}><Icon name={aim.icon || 'gear'} strokeWidth={1.1} />{aim.text}</li>
                                        ))}
                                    </ul>
                                </>
                            ) : null}
                            {item.goals?.length ? (
                                <>
                                    {item.goals_heading ? <h3>{item.goals_heading}</h3> : null}
                                    <ul className="nt-projects__goals list-unstyled">
                                        {item.goals.map((goal, g) => (
                                            <li key={g}>
                                                <Icon name={goal.icon || 'factory'} strokeWidth={1.1} />
                                                <strong>{goal.title}</strong>
                                                {goal.text ? <p>{goal.text}</p> : null}
                                            </li>
                                        ))}
                                    </ul>
                                </>
                            ) : null}
                            {item.note ? <p className="nt-projects__note">{item.note}</p> : null}
                        </article>
                    ))}
                </div>
            </div>
        </section>
    );
}

// Words and a contact on one side; the giving platforms' logos, each with its link, on the other.
export function GivingChannels({ data }) {
    return (
        <section className="nt-section nt-giving">
            <div className="container nt-giving__grid">
                <div>
                    <SectionHeading eyebrow={data.eyebrow} heading={data.heading} />
                    <RichText html={data.body} />
                    {data.contact_name || data.contact_email ? (
                        <p className="nt-giving__contact">
                            {data.contact_name ? <><strong>{data.contact_name}</strong> {data.contact_role}<br /></> : null}
                            {data.contact_email ? <a href={`mailto:${data.contact_email}`}>{data.contact_email}</a> : null}
                        </p>
                    ) : null}
                    <Cta label={data.cta_label} url={data.cta_url} />
                </div>
                <ul className="nt-giving__channels list-unstyled">
                    {(data.channels ?? []).map((channel, i) => (
                        <li key={i}>
                            {channel.logo ? <img src={channel.logo.src} width={channel.logo.width} height={channel.logo.height} alt={channel.name} loading="lazy" /> : <strong>{channel.name}</strong>}
                            {channel.url ? (
                                <SmartLink href={channel.url} newTab className="nt-link-arrow">View<span className="visually-hidden"> {channel.name}</span> <ArrowDot /></SmartLink>
                            ) : (
                                <span className="nt-link-arrow" aria-hidden="true">View <ArrowDot /></span>
                            )}
                        </li>
                    ))}
                </ul>
            </div>
        </section>
    );
}

export const UnlockedKey = 'nt-case-study-unlocked';

// On a case study, everything below this block opens once the visitor has sent the short form.
export function UnlockGate({ data }) {
    return (
        <section className="nt-section nt-unlock">
            <div className="container">
                <div className="nt-unlock__box nt-tone-lavender">
                    <h2>{data.heading || 'Unlock Full Case Study'}</h2>
                    {data.body ? <p>{data.body}</p> : null}
                    <a className="nt-btn" href="#enquiry:case-study">{data.cta_label || 'Unlock Full Case Study'}</a>
                </div>
            </div>
        </section>
    );
}
