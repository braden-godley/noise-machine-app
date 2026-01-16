import { Head, router, usePage } from '@inertiajs/react';
import { MoreVertical, Pause, Play, Trash2, Volume2 } from 'lucide-react';
import { useRef, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import AppLayout from '@/layouts/app-layout';
import { toUrl } from '@/lib/utils';
import { index as soundsIndex, create as soundsCreate, destroy as soundsDestroy } from '@/routes/sounds';
import { type BreadcrumbItem } from '@/types';

interface Sound {
    id: number;
    name: string;
    description: string;
    file: string;
    file_url: string;
    created_at: string;
}

type SoundsPageProps = {
    sounds: Sound[];
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Sounds',
        href: soundsIndex(),
    },
];

function SoundCard({ sound }: { sound: Sound }) {
    const [isPlaying, setIsPlaying] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);
    const audioRef = useRef<HTMLAudioElement>(null);

    const togglePlay = () => {
        if (!audioRef.current) return;

        if (isPlaying) {
            audioRef.current.pause();
        } else {
            audioRef.current.play();
        }
        setIsPlaying(!isPlaying);
    };

    const handleEnded = () => {
        setIsPlaying(false);
    };

    const handleDelete = () => {
        if (!confirm(`Are you sure you want to delete "${sound.name}"?`)) {
            return;
        }

        setIsDeleting(true);
        router.delete(soundsDestroy({ sound: sound.id }).url, {
            preserveScroll: true,
            onFinish: () => setIsDeleting(false),
        });
    };

    return (
        <Card className="group relative overflow-hidden transition-all hover:shadow-lg">
            <CardHeader className="pb-3">
                <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0 flex-1">
                        <CardTitle className="truncate text-lg">{sound.name}</CardTitle>
                        <CardDescription className="mt-1 line-clamp-2">{sound.description}</CardDescription>
                    </div>
                    <div className="flex size-10 shrink-0 items-center justify-center rounded-full bg-violet-500/10 text-violet-600 dark:text-violet-400">
                        <Volume2 className="size-5" />
                    </div>
                </div>
            </CardHeader>
            <CardContent>
                <audio ref={audioRef} src={sound.file_url} onEnded={handleEnded} />
                <div className="flex gap-2">
                    <Button
                        onClick={togglePlay}
                        variant="outline"
                        size="lg"
                        className="flex-1 gap-2"
                    >
                        {isPlaying ? (
                            <>
                                <Pause className="size-5" />
                                Stop
                            </>
                        ) : (
                            <>
                                <Play className="size-5" />
                                Play
                            </>
                        )}
                    </Button>
                    <DropdownMenu>
                        <DropdownMenuTrigger asChild>
                            <Button variant="outline" size="lg" className="px-3">
                                <MoreVertical className="size-5" />
                            </Button>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end">
                            <DropdownMenuItem
                                variant="destructive"
                                onClick={handleDelete}
                                disabled={isDeleting}
                            >
                                <Trash2 className="size-4" />
                                {isDeleting ? 'Deleting...' : 'Delete'}
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </div>
            </CardContent>
        </Card>
    );
}

export default function SoundsIndex() {
    const { sounds } = usePage<SoundsPageProps>().props;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Sounds" />
            <div className="flex h-full flex-1 flex-col gap-6 rounded-xl p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-xl font-semibold">Sound Library</h1>
                        <p className="text-sm text-muted-foreground">
                            Browse and listen to all uploaded sounds.
                        </p>
                    </div>
                    <Button asChild>
                        <a href={toUrl(soundsCreate())}>Upload Sound</a>
                    </Button>
                </div>

                {sounds.length === 0 ? (
                    <div className="flex flex-1 flex-col items-center justify-center gap-4 rounded-xl border border-dashed border-muted-foreground/25 p-12">
                        <div className="flex size-16 items-center justify-center rounded-full bg-muted">
                            <Volume2 className="size-8 text-muted-foreground" />
                        </div>
                        <div className="text-center">
                            <h2 className="font-medium">No sounds yet</h2>
                            <p className="text-sm text-muted-foreground">
                                Upload your first sound to get started.
                            </p>
                        </div>
                        <Button asChild>
                            <a href={toUrl(soundsCreate())}>Upload Sound</a>
                        </Button>
                    </div>
                ) : (
                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        {sounds.map((sound) => (
                            <SoundCard key={sound.id} sound={sound} />
                        ))}
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
