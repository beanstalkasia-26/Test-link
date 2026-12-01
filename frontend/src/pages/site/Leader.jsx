import { useState } from 'react';
import Icon from '../../components/Icon';
import { blockSwitch, Breadcrumbs, RichText } from '../../components/site/Common';
import Layout from '../../components/site/Layout';
import { Media } from '../../components/ResponsiveImage';

export function ReadMore({ html, summary }) {
    const [open, setOpen] = useState(false);
    if (!html) return summary ? <p className="nt-lead">{summary}</p> : null;
    return (
        <div className={`nt-readmore ${open ? 'is-open' : ''}`}>
            <RichText html={html} />
            <button type="button" className="nt-readmore__toggle" aria-expanded={open} onClick={() => setOpen(!open)}>
                {open ? 'Read less' : 'Read more'} <Icon name="chevronDown" strokeWidth={2} />
            </button>
        </div>
    );
}

const SAMPLE_ACHIEVEMENTS = [1, 2, 3].map((n) => ({ year: 'Year', title: `SAMPLE – Achievement ${n}`, text: 'SAMPLE – replace with real content.' }));

export default function Leader({ person, breadcrumbs, hidden }) {
    const show = blockSwitch(hidden);
    return (
        <>
            <section className="nt-profile-hero">
                <div className="container">
                    <div className="nt-profile-hero__grid">
                        <Media image={person.photo} sizes="(min-width: 992px) 26rem, 90vw" priority alt="" className="nt-profile-hero__media" />
                        <div className="nt-profile-hero__text">
                            {person.group ? <p className="nt-pill nt-hero-in">{person.group}</p> : null}
                            <h1 className="nt-hero-in" style={{ '--d': 1 }}>{person.name}</h1>
                            {person.designation ? <p className="nt-profile-hero__role nt-hero-in" style={{ '--d': 2 }}>{person.designation}</p> : null}
                            {person.organisation ? <p className="mb-0 nt-hero-in" style={{ '--d': 2 }}>{person.organisation}</p> : null}
                        </div>
                    </div>
                </div>
            </section>
            <Breadcrumbs items={breadcrumbs} />
            {show('biography') || show('achievements') ? (
                <section className="nt-section">
                    <div className="container">
                        <div className="row g-5 nt-profile-split">
                            {show('biography') ? (
                                <div className="col-lg-6">
                                    <h2 className="nt-h2">Biography</h2>
                                    <ReadMore html={person.bio} summary={person.summary || 'SAMPLE – Biography to be added.'} />
                                </div>
                            ) : null}
                            {show('achievements') ? (
                                <div className="col-lg-6 nt-profile-split__aside">
                                    <h2 className="nt-h3">Awards & Achievements</h2>
                                    <ol className="nt-achievements">
                                        {(person.achievements?.length ? person.achievements : SAMPLE_ACHIEVEMENTS).map((a, i) => (
                                            <li key={i}>
                                                <div className="nt-achievements__value"><strong>{a.year}</strong></div>
                                                <div className="nt-achievements__text">
                                                    <h3>{a.title}</h3>
                                                    {a.text ? <p>{a.text}</p> : null}
                                                </div>
                                            </li>
                                        ))}
                                    </ol>
                                </div>
                            ) : null}
                        </div>
                    </div>
                </section>
            ) : null}
        </>
    );
}

Leader.layout = (page) => <Layout>{page}</Layout>;
