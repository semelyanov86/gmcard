import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

/** The sign-in by an email and a password, the same on its page and in the window of the header. */
export function useLoginForm() {
    const form = useForm({
        email: '',
        password: '',
    });
    const isPasswordShown = ref(false);

    function submit(): void {
        form.post(route('login'), {
            onFinish: () => form.reset('password'),
        });
    }

    return { form, isPasswordShown, submit };
}
