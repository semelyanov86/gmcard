import type { MetaData } from '@/types/schema';
import { useHead } from '@unhead/vue';

/** What the landing tells social networks and search engines besides the title and the description, see PageHead.vue. */
export function useSchema(meta: MetaData): void {
    const createSchemaScripts = () => {
        const scripts = [];

        if (meta.schema?.organization) {
            scripts.push({
                type: 'application/ld+json' as const,
                innerHTML: JSON.stringify({
                    '@context': 'https://schema.org',
                    ...meta.schema.organization,
                }),
            });
        }

        if (meta.schema?.website) {
            scripts.push({
                type: 'application/ld+json' as const,
                innerHTML: JSON.stringify({
                    '@context': 'https://schema.org',
                    ...meta.schema.website,
                }),
            });
        }

        return scripts;
    };

    useHead({
        meta: [
            ...(meta.keywords ? [{ name: 'keywords', content: meta.keywords }] : []),
            { property: 'og:title', content: meta.og.title },
            { property: 'og:description', content: meta.og.description },
            { property: 'og:image', content: meta.og.image },
            { property: 'og:type', content: meta.og.type },
            // Twitter/X Card теги
            ...(meta.twitter
                ? [
                      { name: 'twitter:card', content: meta.twitter.card },
                      { name: 'twitter:title', content: meta.twitter.title },
                      { name: 'twitter:description', content: meta.twitter.description },
                      { name: 'twitter:image', content: meta.twitter.image },
                      { name: 'twitter:site', content: meta.twitter.site },
                  ]
                : []),
        ],
        script: createSchemaScripts(),
    });
}
