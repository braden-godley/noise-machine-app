import { Head, useForm } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Upload Sound',
        href: '/sounds/create',
    },
];

export default function CreateSound() {
    const [generalError, setGeneralError] = useState<string | null>(null);
    const { data, setData, post, processing, errors } = useForm<{
        name: string;
        file: File | null;
    }>({
        name: '',
        file: null,
    });

    const handleSubmit = (e: FormEvent) => {
        e.preventDefault();
        setGeneralError(null);
        post('/sounds', {
            onError: (errors) => {
                // Check for file size related errors
                if (errors.file) {
                    const fileError = errors.file.toLowerCase();
                    if (fileError.includes('large') || fileError.includes('size') || fileError.includes('max')) {
                        setGeneralError('The file is too large. Please choose a smaller file.');
                        return;
                    }
                }
                // Check for general upload errors (e.g., PHP max upload size exceeded)
                if (Object.keys(errors).length === 0) {
                    setGeneralError('Upload failed. The file may be too large.');
                }
            },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Upload Sound" />
            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-6">
                <div>
                    <h1 className="text-xl font-semibold">Upload Sound</h1>
                    <p className="text-sm text-muted-foreground">
                        Add a name and an MP3, WAV, or OGG file.
                    </p>
                </div>
                <form
                    onSubmit={handleSubmit}
                    className="flex max-w-2xl flex-col gap-4"
                >
                    {generalError && (
                        <div className="rounded-md border border-destructive/50 bg-destructive/10 p-4 text-sm text-destructive">
                            {generalError}
                        </div>
                    )}
                    <label className="flex flex-col gap-2 text-sm font-medium">
                        Name
                        <input
                            type="text"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            required
                            maxLength={255}
                            className="rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm"
                        />
                        {errors.name && (
                            <span className="text-sm text-destructive">{errors.name}</span>
                        )}
                    </label>
                    <label className="flex flex-col gap-2 text-sm font-medium">
                        Sound file
                        <input
                            type="file"
                            onChange={(e) => setData('file', e.target.files?.[0] ?? null)}
                            accept=".mp3,.wav,.ogg"
                            required
                            className="rounded-md border border-input bg-background px-3 py-2 text-sm shadow-sm"
                        />
                        {errors.file && (
                            <span className="text-sm text-destructive">
                                {errors.file.toLowerCase().includes('large') ||
                                errors.file.toLowerCase().includes('size') ||
                                errors.file.toLowerCase().includes('max')
                                    ? 'The file is too large. Please choose a smaller file.'
                                    : errors.file}
                            </span>
                        )}
                    </label>
                    <div>
                        <button
                            type="submit"
                            disabled={processing}
                            className="inline-flex items-center rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow-sm disabled:opacity-50"
                        >
                            {processing ? 'Uploading...' : 'Upload'}
                        </button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
