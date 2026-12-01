import { ArrowDot } from '../Icon';
import { Media } from '../ResponsiveImage';
import SmartLink from '../SmartLink';

export const tagOf = (post) => post.category || post.type || 'Blog';

export default function BlogCard({ post, headingLevel = 3, linkLabel = 'View' }) {
    const Heading = `h${headingLevel}`;
    return (
        <article className="nt-blog-card">
            <Media className="nt-blog-card__media" image={post.image} sizes="(min-width: 1200px) 480px, (min-width: 768px) 40vw, 105vw" alt="" />
            <div className="nt-blog-card__meta">
                <span className="nt-blog-card__tag">{tagOf(post)}</span>
                {post.date ? <time dateTime={post.datetime}>{post.date}</time> : null}
            </div>
            <Heading className="nt-blog-card__title">
                <SmartLink href={post.url} className="stretched-link">
                    {post.title}
                </SmartLink>
            </Heading>
            {post.excerpt ? <p className="nt-blog-card__excerpt">{post.excerpt}</p> : null}
            <span className="nt-link-arrow mt-auto" aria-hidden="true">
                {linkLabel} <ArrowDot />
            </span>
        </article>
    );
}
