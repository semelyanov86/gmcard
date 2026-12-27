import { ref } from 'vue';

type Links = Record<string, string[]>;

/**
 * The inputs for the links of every network. An empty input exists only on the screen, the form gets the links
 * without it.
 */
export function useSocialLinks(networkIds: string[], initial: Links, publish: (links: Links) => void) {
    const inputs = ref<Links>(Object.fromEntries(networkIds.map((id) => [id, initial[id]?.length ? [...initial[id]] : ['']])));

    function change(id: string, links: string[]): void {
        inputs.value[id] = links.length > 0 ? links : [''];
        publish(Object.fromEntries(Object.entries(inputs.value).map(([network, values]) => [network, values.filter(Boolean)])));
    }

    function updateLink(id: string, index: number, value: string): void {
        change(
            id,
            inputs.value[id].map((link, i) => (i === index ? value : link)),
        );
    }

    function addLink(id: string): void {
        change(id, [...inputs.value[id], '']);
    }

    function removeLink(id: string, index: number): void {
        change(
            id,
            inputs.value[id].filter((_, i) => i !== index),
        );
    }

    function clearLinks(id: string): void {
        change(id, []);
    }

    return { inputs, updateLink, addLink, removeLink, clearLinks };
}
