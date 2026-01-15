import { Head, usePage } from '@inertiajs/react';
import { Pause, Play, Volume2 } from 'lucide-react';
import { useRef, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import { index as soundsIndex } from '@/routes/sounds';
import { create as soundsCreate } from '@/routes/sounds';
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
    const audioRef = useRef<HTMLAudioElement>(null);
    const [isPlaying, setIsPlaying] = useState(false);
    const [progress, setProgress] = useState(0);

    const togglePlay = () => {
        if (!audioRef.current) return;

        if (isPlaying) {
            audioRef.current.pause();
        } else {
            audioRef.current.play();
        }
        setIsPlaying(!isPlaying);
    };

    const handleTimeUpdate = () => {
        if (!audioRef.current) return;
        const current = audioRef.current.currentTime;
        const duration = audioRef.current.duration;
        setProgress((current / duration) * 100);
    };

    const handleEnded = () => {
        setIsPlaying(false);
        setProgress(0);
    };

    const handleSeek = (e: React.MouseEvent<HTMLDivElement>) => {
        if (!audioRef.current) return;
        const rect = e.currentTarget.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const percentage = x / rect.width;
        audioRef.current.currentTime = percentage * audioRef.current.duration;
    };

    return (
        <Card className="group relative overflow-hidden transition-all hover:shadow-lg">
            <div className="absolute inset-0 bg-gradient-to-br from-violet-500/5 via-transparent to-fuchsia-500/5 opacity-0 transition-opacity group-hover:opacity-100" />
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
            <CardContent className="space-y-3">
                <audio
                    ref={audioRef}
                    src={sound.file_url}
                    onTimeUpdate={handleTimeUpdate}
                    onEnded={handleEnded}
                    preload="metadata"
                />

                {/* Progress bar */}
                <div
                    className="h-1.5 cursor-pointer overflow-hidden rounded-full bg-muted"
                    onClick={handleSeek}
                    role="slider"
                    aria-valuenow={progress}
                    aria-valuemin={0}
                    aria-valuemax={100}
                    tabIndex={0}
                >
                    <div
                        className="h-full rounded-full bg-gradient-to-r from-violet-500 to-fuchsia-500 transition-all"
                        style={{ width: `${progress}%` }}
                    />
                </div>

                {/* Play/Pause button */}
                <Button
                    onClick={togglePlay}
                    variant={isPlaying ? 'secondary' : 'default'}
                    className="w-full gap-2"
                >
                    {isPlaying ? (
                        <>
                            <Pause className="size-4" />
                            Pause
                        </>
                    ) : (
                        <>
                            <Play className="size-4" />
                            Play
                        </>
                    )}
                </Button>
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
                        <a href={soundsCreate()}>Upload Sound</a>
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
                            <a href={soundsCreate()}>Upload Sound</a>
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
