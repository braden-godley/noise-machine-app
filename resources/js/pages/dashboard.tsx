import { Head } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, Pause, Play, Volume2, VolumeX } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';

import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Slider } from '@/components/ui/slider';
import AppLayout from '@/layouts/app-layout';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';

interface Sound {
    id: number;
    name: string;
    description: string;
    file: string;
    file_url: string;
}

interface NoiseMachineState {
    is_playing: boolean;
    volume: number;
    sound: Sound | null;
    next_sound: Sound | null;
    previous_sound: Sound | null;
}

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
];

export default function Dashboard() {
    const [machineState, setMachineState] = useState<NoiseMachineState | null>(null);
    const [isLoading, setIsLoading] = useState(true);
    const [localVolume, setLocalVolume] = useState<number | null>(null);
    const volumeTimeoutRef = useRef<ReturnType<typeof setTimeout> | null>(null);
    const lastVolumeChangeRef = useRef<number>(0);

    const fetchState = useCallback(async () => {
        try {
            const response = await fetch('/api/noise-machine');
            if (response.ok) {
                const data = await response.json();
                setMachineState(data);
                // Only sync volume from server if user hasn't interacted recently (500ms grace period)
                const timeSinceLastChange = Date.now() - lastVolumeChangeRef.current;
                if (timeSinceLastChange > 500) {
                    setLocalVolume(data.volume);
                }
            }
        } catch (error) {
            console.error('Failed to fetch noise machine state:', error);
        } finally {
            setIsLoading(false);
        }
    }, []);

    useEffect(() => {
        fetchState();
        const interval = setInterval(fetchState, 1000);
        return () => clearInterval(interval);
    }, [fetchState]);

    const handleToggle = async () => {
        try {
            const response = await fetch('/api/noise-machine/toggle', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
            });
            if (response.ok) {
                const data = await response.json();
                setMachineState((prev) => (prev ? { ...prev, is_playing: data.is_playing } : null));
            }
        } catch (error) {
            console.error('Failed to toggle:', error);
        }
    };

    const handleVolumeChange = (value: number[]) => {
        const newVolume = value[0];
        setLocalVolume(newVolume);
        lastVolumeChangeRef.current = Date.now();

        if (volumeTimeoutRef.current) {
            clearTimeout(volumeTimeoutRef.current);
        }

        volumeTimeoutRef.current = setTimeout(async () => {
            try {
                await fetch('/api/noise-machine/volume', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ volume: newVolume }),
                });
            } catch (error) {
                console.error('Failed to set volume:', error);
            }
        }, 150);
    };

    const handleSetSound = async (soundId: number) => {
        try {
            const response = await fetch('/api/noise-machine/sound', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ sound_id: soundId }),
            });
            if (response.ok) {
                const data = await response.json();
                setMachineState((prev) =>
                    prev
                        ? {
                              ...prev,
                              sound: data.sound,
                              next_sound: data.next_sound,
                              previous_sound: data.previous_sound,
                          }
                        : null
                );
            }
        } catch (error) {
            console.error('Failed to set sound:', error);
        }
    };

    const handlePrevious = () => {
        if (machineState?.previous_sound) {
            handleSetSound(machineState.previous_sound.id);
        }
    };

    const handleNext = () => {
        if (machineState?.next_sound) {
            handleSetSound(machineState.next_sound.id);
        }
    };

    const displayVolume = localVolume ?? machineState?.volume ?? 50;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 items-center justify-center p-4">
                <Card className="w-full max-w-md shadow-2xl">
                    <CardContent className="p-8">
                        {isLoading ? (
                            <div className="flex flex-col items-center gap-6 py-8">
                                <div className="size-16 animate-pulse rounded-full bg-muted" />
                                <div className="h-6 w-32 animate-pulse rounded bg-muted" />
                            </div>
                        ) : (
                            <div className="flex flex-col items-center gap-8">
                                {/* Sound Name Display */}
                                <div className="text-center">
                                    <div className="mb-2 flex items-center justify-center">
                                        <div
                                            className={`flex size-20 items-center justify-center rounded-full transition-all duration-300 ${
                                                machineState?.is_playing
                                                    ? 'bg-violet-500/20 text-violet-500 ring-4 ring-violet-500/30'
                                                    : 'bg-muted text-muted-foreground'
                                            }`}
                                        >
                                            <Volume2 className="size-10" />
                                        </div>
                                    </div>
                                    <h2 className="mt-4 text-2xl font-bold tracking-tight">
                                        {machineState?.sound?.name ?? 'No Sound Selected'}
                                    </h2>
                                    {machineState?.sound?.description && (
                                        <p className="mt-1 text-sm text-muted-foreground">
                                            {machineState.sound.description}
                                        </p>
                                    )}
                                    <div className="mt-2 flex items-center justify-center gap-2">
                                        <span
                                            className={`inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ${
                                                machineState?.is_playing
                                                    ? 'bg-green-500/10 text-green-600 dark:text-green-400'
                                                    : 'bg-neutral-500/10 text-neutral-600 dark:text-neutral-400'
                                            }`}
                                        >
                                            {machineState?.is_playing ? 'Playing' : 'Stopped'}
                                        </span>
                                    </div>
                                </div>

                                {/* Volume Slider */}
                                <div className="w-full space-y-3">
                                    <div className="flex items-center justify-between text-sm">
                                        <div className="flex items-center gap-2 text-muted-foreground">
                                            {displayVolume === 0 ? (
                                                <VolumeX className="size-4" />
                                            ) : (
                                                <Volume2 className="size-4" />
                                            )}
                                            <span>Volume</span>
                                        </div>
                                        <span className="font-medium tabular-nums">{displayVolume}%</span>
                                    </div>
                                    <Slider
                                        value={[displayVolume]}
                                        onValueChange={handleVolumeChange}
                                        min={0}
                                        max={100}
                                        step={1}
                                        className="w-full"
                                    />
                                </div>

                                {/* Controls */}
                                <div className="flex items-center gap-3">
                                    <Button
                                        variant="outline"
                                        size="icon"
                                        onClick={handlePrevious}
                                        disabled={!machineState?.previous_sound}
                                        className="size-12 rounded-full"
                                    >
                                        <ChevronLeft className="size-6" />
                                    </Button>

                                    <Button
                                        size="icon"
                                        onClick={handleToggle}
                                        className={`size-16 rounded-full transition-all ${
                                            machineState?.is_playing
                                                ? 'bg-violet-600 hover:bg-violet-700'
                                                : 'bg-primary hover:bg-primary/90'
                                        }`}
                                    >
                                        {machineState?.is_playing ? (
                                            <Pause className="size-8" />
                                        ) : (
                                            <Play className="size-8 translate-x-0.5" />
                                        )}
                                    </Button>

                                    <Button
                                        variant="outline"
                                        size="icon"
                                        onClick={handleNext}
                                        disabled={!machineState?.next_sound}
                                        className="size-12 rounded-full"
                                    >
                                        <ChevronRight className="size-6" />
                                    </Button>
                                </div>

                                {/* Sound Navigation Info */}
                                <div className="flex w-full items-center justify-between text-xs text-muted-foreground">
                                    <span className="w-24 truncate text-left">
                                        {machineState?.previous_sound?.name ?? '—'}
                                    </span>
                                    <span className="text-center">Current</span>
                                    <span className="w-24 truncate text-right">
                                        {machineState?.next_sound?.name ?? '—'}
                                    </span>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
