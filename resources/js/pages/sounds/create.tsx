import { Head, usePage } from '@inertiajs/react';

import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

type CreateSoundPageProps = {
    csrfToken: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Upload Sound',
        href: '/sounds/create',
    },
];

export default function CreateSound() {
    const { csrfToken } = usePage<CreateSoundPageProps>().props;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Upload Sound" />
            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-6">
                <div>
                    <h1 className="text-xl font-semibold">Upload Sound</h1>
                    <p className="text-sm text-muted-foreground">
                        Add a name, description, and an MP3, WAV, or OGG file.
                    </p>
                </div>
                <form
                    action="/sounds"
                    method="post"
                    encType="multipart/form-data"
                    className="flex max-w-2xl flex-col gap-4"
                >
                    <input type="hidden" name="_token" value={csrfToken} />
                    <label className="flex flex-col gap-2 text-sm font-medium">
                        Name
                        <input
                            type="text"
                            name="name"
                            required
                            maxLength={255}
                            className="rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm"
                        />
                    </label>
                    <label className="flex flex-col gap-2 text-sm font-medium">
                        Description
                        <textarea
                            name="description"
                            required
                            maxLength={255}
                            className="min-h-[120px] rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm"
                        />
                    </label>
                    <label className="flex flex-col gap-2 text-sm font-medium">
                        Sound file
                        <input
                            type="file"
                            name="file"
                            accept=".mp3,.wav,.ogg"
                            required
                            className="rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm"
                        />
                    </label>
                    <div>
                        <button
                            type="submit"
                            className="inline-flex items-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow-sm"
                        >
                            Upload
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
