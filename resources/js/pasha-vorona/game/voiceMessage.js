export const VOICE_MESSAGE_UNLOCK_FLOORS = Object.freeze([3, 9, 15]);

export function advanceVoiceMessage(current, floor) {
    if (VOICE_MESSAGE_UNLOCK_FLOORS.includes(floor)) {
        return { available: true, prompt: true, unlockedFloor: floor };
    }

    return {
        available: Boolean(current?.available),
        prompt: false,
        unlockedFloor: current?.unlockedFloor ?? null,
    };
}
