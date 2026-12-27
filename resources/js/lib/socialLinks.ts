/** Where the icon of a network leads. A mailbox is stored as a plain address, older promos may have a link there. */
export function socialLinkHref(network: string, link: string): string {
    return network === 'email' && !link.includes(':') ? `mailto:${link}` : link;
}
