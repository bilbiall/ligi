<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import HubFcLogo from '@/Components/HubFcLogo.vue';
import InlineToast from '@/Components/InlineToast.vue';
import InputError from '@/Components/InputError.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import { Head, useForm } from '@inertiajs/vue3';
import useInlineToast from '@/Composables/useInlineToast';
import { computed, onMounted, ref, watch } from 'vue';

const props = defineProps({
    starters: { type: Array, default: () => [] },
    bench: { type: Array, default: () => [] },
    players: { type: Array, default: () => [] },
    captainId: { type: Number, default: null },
    viceCaptainId: { type: Number, default: null },
    canManageSquad: { type: Boolean, default: false },
    availablePositions: { type: Array, default: () => [] },
    savedFormationPresets: { type: Array, default: () => [] },
});

const pitchRef = ref(null);
const draggingId = ref(null);
const draggedBenchId = ref(null);
const starterToAdd = ref('');
const selectedFormation = ref('4-3-3');
const defaultAvatar = '/img/default-player-avatar.svg';
const shirtImage = '/img/player-shirt.svg';
const benchLimit = 6;
const benchOrderMode = ref('auto');
const benchOrderModeStorageKey = 'team.benchOrderMode';
const customPresetStorageKey = 'team.customPresets';
const contextStarterId = ref(null);
const contextMenuVisible = ref(false);
const contextMenuX = ref(0);
const contextMenuY = ref(0);
const lastDragTimestamp = ref(0);
const newPresetName = ref('');
const customPresets = ref((props.savedFormationPresets || []).map((preset) => ({
    id: preset.id,
    name: preset.name,
    slots: Array.isArray(preset.slots) ? preset.slots : [],
})));
const presetMessage = ref('');
const minPlayerDistance = 9;
const spacingBlockedPlayerId = ref(null);
const spacingPulseKey = ref(0);
const captainId = ref(props.captainId ?? null);
const viceCaptainId = ref(props.viceCaptainId ?? null);
let presetMessageTimeout = null;
let spacingBlockedTimeout = null;

const {
    visible: savedToastVisible,
    type: savedToastType,
    message: savedToastMessage,
    showToast: showTeamToast,
    hideToast: hideTeamToast,
} = useInlineToast({ duration: 2200 });

const formationSlots = {
    '4-3-3': ['GK', 'LB', 'LCB', 'RCB', 'RB', 'LCM', 'CM', 'RCM', 'LW', 'ST', 'RW'],
    '4-4-2': ['GK', 'LB', 'LCB', 'RCB', 'RB', 'LM', 'LCM', 'RCM', 'RM', 'CF', 'ST'],
    '3-5-2': ['GK', 'LCB', 'CB', 'RCB', 'LWB', 'LCM', 'CM', 'RCM', 'RWB', 'CF', 'ST'],
};

const formationCoordinates = {
    '4-3-3': [
        { x: 50, y: 10 },
        { x: 18, y: 30 },
        { x: 38, y: 24 },
        { x: 62, y: 24 },
        { x: 82, y: 30 },
        { x: 34, y: 47 },
        { x: 50, y: 42 },
        { x: 66, y: 47 },
        { x: 16, y: 66 },
        { x: 50, y: 73 },
        { x: 84, y: 66 },
    ],
    '4-4-2': [
        { x: 50, y: 10 },
        { x: 16, y: 31 },
        { x: 37, y: 24 },
        { x: 63, y: 24 },
        { x: 84, y: 31 },
        { x: 14, y: 53 },
        { x: 37, y: 46 },
        { x: 63, y: 46 },
        { x: 86, y: 53 },
        { x: 38, y: 71 },
        { x: 62, y: 71 },
    ],
    '3-5-2': [
        { x: 50, y: 10 },
        { x: 30, y: 25 },
        { x: 50, y: 22 },
        { x: 70, y: 25 },
        { x: 10, y: 50 },
        { x: 35, y: 47 },
        { x: 50, y: 42 },
        { x: 65, y: 47 },
        { x: 90, y: 50 },
        { x: 38, y: 71 },
        { x: 62, y: 71 },
    ],
};

const defaultFormationOptions = [
    { value: '4-3-3', label: '4-3-3' },
    { value: '4-4-2', label: '4-4-2' },
    { value: '3-5-2', label: '3-5-2' },
];

const normalizePlayablePositions = (player) => {
    if (Array.isArray(player.playable_positions) && player.playable_positions.length > 0) {
        return player.playable_positions;
    }

    if (player.position) {
        return [player.position];
    }

    return ['CM'];
};

const hasRedCard = (player) => {
    if (!player) {
        return false;
    }

    if (typeof player.has_red_card === 'boolean') {
        return player.has_red_card;
    }

    return Number(player.total_red_cards ?? 0) > 0;
};

const getPrimaryPosition = (player) => {
    const playable = normalizePlayablePositions(player);
    return playable[0] || player.position || 'CM';
};

const getBenchRank = (player) => {
    const position = getPrimaryPosition(player);

    if (position === 'GK') {
        return 0;
    }

    if (['LB', 'LCB', 'CB', 'RCB', 'RB', 'LWB', 'RWB'].includes(position)) {
        return 1;
    }

    if (['LDM', 'CDM', 'RDM', 'LM', 'LCM', 'CM', 'RCM', 'RM', 'LAM', 'CAM', 'RAM'].includes(position)) {
        return 2;
    }

    return 3;
};

const orderBenchIds = (ids) => {
    const playersById = new Map(props.players.map((player) => [player.id, player]));

    return [...ids]
        .map((id) => playersById.get(id))
        .filter(Boolean)
        .sort((first, second) => {
            const rankDiff = getBenchRank(first) - getBenchRank(second);
            if (rankDiff !== 0) {
                return rankDiff;
            }

            return (first.jersey_number || 999) - (second.jersey_number || 999);
        })
        .map((player) => player.id)
        .slice(0, benchLimit);
};

const starterEditor = ref(
    props.starters.map((player) => ({
        id: player.id,
        name: player.name,
        jersey_number: player.jersey_number,
        position: player.position || 'CM',
        leadership_role: player.leadership_role || null,
        playable_positions: normalizePlayablePositions(player),
        profile_image_url: player.profile_image_url || null,
        appearances: player.appearances ?? 0,
        total_goals: player.total_goals ?? 0,
        total_assists: player.total_assists ?? 0,
        total_yellow_cards: player.total_yellow_cards ?? 0,
        total_red_cards: player.total_red_cards ?? 0,
        has_red_card: hasRedCard(player),
        pitch_x: Number(player.pitch_x),
        pitch_y: Number(player.pitch_y),
    }))
);

const benchSelected = ref(props.bench.map((player) => player.id).slice(0, benchLimit));

const form = useForm({
    starters: [],
    bench: [],
    captain_id: null,
    vice_captain_id: null,
    formation_presets: [],
});

const buildSquadPayload = (starters, benchIds, currentCaptainId, currentViceCaptainId) => ({
    starters: starters.map((player, index) => ({
        id: player.id,
        position: player.position,
        pitch_x: Number(Number(player.pitch_x).toFixed(2)),
        pitch_y: Number(Number(player.pitch_y).toFixed(2)),
        sort_order: index + 1,
    })),
    bench: [...benchIds],
    captain_id: currentCaptainId,
    vice_captain_id: currentViceCaptainId,
});

const serializePayload = (payload) => JSON.stringify(payload);

const initialSquadSignature = ref(
    serializePayload(buildSquadPayload(props.starters, props.bench.map((player) => player.id), props.captainId ?? null, props.viceCaptainId ?? null))
);

const effectiveBenchIds = computed(() => {
    if (benchOrderMode.value === 'auto') {
        return orderBenchIds(benchSelected.value);
    }

    return [...benchSelected.value].slice(0, benchLimit);
});

const currentSquadPayload = computed(() => buildSquadPayload(starterEditor.value, effectiveBenchIds.value, captainId.value, viceCaptainId.value));

const hasUnsavedSquadChanges = computed(() => {
    return serializePayload(currentSquadPayload.value) !== initialSquadSignature.value;
});

const displayBench = computed(() => {
    const byId = new Map(props.players.map((player) => [player.id, player]));

    return effectiveBenchIds.value
        .map((id) => byId.get(id))
        .filter(Boolean)
        .map((player) => ({
            id: player.id,
            name: player.name,
            position: player.position,
            leadership_role: player.leadership_role || null,
            playable_positions: normalizePlayablePositions(player),
            profile_image_url: player.profile_image_url || null,
            jersey_number: player.jersey_number,
            appearances: player.appearances ?? 0,
            total_goals: player.total_goals ?? 0,
            total_assists: player.total_assists ?? 0,
            total_yellow_cards: player.total_yellow_cards ?? 0,
            total_red_cards: player.total_red_cards ?? 0,
            has_red_card: hasRedCard(player),
        }));
});

const benchSlots = computed(() => {
    const filled = [...displayBench.value];

    while (filled.length < benchLimit) {
        filled.push(null);
    }

    return filled;
});

const contextStarter = computed(() => (
    starterEditor.value.find((player) => player.id === contextStarterId.value) || null
));

const playerById = computed(() => new Map(props.players.map((player) => [player.id, player])));

const contextStarterStats = computed(() => {
    if (!contextStarter.value) {
        return null;
    }

    return playerById.value.get(contextStarter.value.id) || contextStarter.value;
});

const compatibleBenchPlayers = computed(() => {
    if (!contextStarter.value) {
        return [];
    }

    return displayBench.value.filter((benchPlayer) => (
        !hasRedCard(benchPlayer)
        && normalizePlayablePositions(benchPlayer).includes(contextStarter.value.position)
    ));
});

const designationByPlayerId = computed(() => {
    const map = new Map();

    if (captainId.value) {
        map.set(captainId.value, 'C');
    }

    if (viceCaptainId.value) {
        map.set(viceCaptainId.value, 'VC');
    }

    return map;
});

const designationLabel = (playerId) => designationByPlayerId.value.get(playerId) || null;

const designationClass = (playerId) => {
    const label = designationLabel(playerId);

    if (label === 'C') {
        return 'bg-amber-100 text-amber-700 border border-amber-300';
    }

    if (label === 'VC') {
        return 'bg-sky-100 text-sky-700 border border-sky-300';
    }

    return '';
};

const setLeadershipResponsibility = (responsibility) => {
    if (!contextStarter.value || !canManageSquad) {
        return;
    }

    if (responsibility === 'captain') {
        captainId.value = contextStarter.value.id;
        if (viceCaptainId.value === contextStarter.value.id) {
            viceCaptainId.value = null;
        }
        return;
    }

    viceCaptainId.value = contextStarter.value.id;
    if (captainId.value === contextStarter.value.id) {
        captainId.value = null;
    }
};

const clearLeadershipForContext = () => {
    if (!contextStarter.value || !canManageSquad) {
        return;
    }

    if (captainId.value === contextStarter.value.id) {
        captainId.value = null;
    }

    if (viceCaptainId.value === contextStarter.value.id) {
        viceCaptainId.value = null;
    }
};

const formationOptions = computed(() => {
    const custom = customPresets.value.map((preset) => ({
        value: `custom:${preset.id}`,
        label: `${preset.name} (Custom)`,
    }));

    return [...defaultFormationOptions, ...custom];
});

const selectedCustomPresetId = computed(() => (
    selectedFormation.value.startsWith('custom:')
        ? selectedFormation.value.replace('custom:', '')
        : null
));

const getPlayerAvatar = (player) => player?.profile_image_url || defaultAvatar;

const formatPlayerDisplayName = (fullName) => {
    if (!fullName || typeof fullName !== 'string') {
        return '';
    }

    const parts = fullName.trim().split(/\s+/).filter(Boolean);

    if (parts.length < 2) {
        return fullName;
    }

    return `${parts[0]} ${parts[1].charAt(0).toUpperCase()}.`;
};

const onAvatarError = (event) => {
    if (event?.target) {
        event.target.src = defaultAvatar;
    }
};

const availableStarterCandidates = computed(() => {
    const selectedStarterIds = starterEditor.value.map((player) => player.id);

    return props.players.filter((player) => !selectedStarterIds.includes(player.id) && !hasRedCard(player));
});

const availableBenchCandidates = computed(() => {
    const selectedStarterIds = starterEditor.value.map((player) => player.id);

    return props.players.filter((player) => !selectedStarterIds.includes(player.id) && !hasRedCard(player));
});

const getDefaultCoords = (position, fallbackIndex = 0) => {
    const map = {
        GK: { x: 50, y: 10 },
        LB: { x: 20, y: 30 },
        LCB: { x: 38, y: 27 },
        CB: { x: 50, y: 26 },
        RCB: { x: 62, y: 27 },
        RB: { x: 80, y: 30 },
        LWB: { x: 14, y: 42 },
        RWB: { x: 86, y: 42 },
        LDM: { x: 36, y: 38 },
        CDM: { x: 50, y: 37 },
        RDM: { x: 64, y: 38 },
        LM: { x: 20, y: 48 },
        LCM: { x: 38, y: 48 },
        CM: { x: 50, y: 50 },
        RCM: { x: 62, y: 48 },
        RM: { x: 80, y: 48 },
        LW: { x: 18, y: 60 },
        LAM: { x: 42, y: 58 },
        CAM: { x: 50, y: 60 },
        RAM: { x: 58, y: 58 },
        RW: { x: 82, y: 60 },
        LF: { x: 42, y: 68 },
        CF: { x: 50, y: 70 },
        RF: { x: 58, y: 68 },
        ST: { x: 50, y: 74 },
    };

    return map[position] || {
        x: 20 + ((fallbackIndex % 4) * 20),
        y: 22 + (Math.floor(fallbackIndex / 4) * 12),
    };
};

const getStarterPositionOptions = (starter) => {
    if (Array.isArray(starter.playable_positions) && starter.playable_positions.length > 0) {
        return starter.playable_positions;
    }

    return props.availablePositions;
};

const applyFormation = () => {
    if (!props.canManageSquad) {
        return;
    }

    const isCustomPreset = selectedFormation.value.startsWith('custom:');
    const activeCustomPreset = isCustomPreset
        ? customPresets.value.find((preset) => preset.id === selectedFormation.value.replace('custom:', ''))
        : null;

    if (isCustomPreset && !activeCustomPreset) {
        presetMessage.value = 'Selected custom preset was not found.';
        return;
    }

    const slots = formationSlots[selectedFormation.value] || formationSlots['4-3-3'];
    const presetCoordinates = formationCoordinates[selectedFormation.value] || [];

    const allCandidates = props.players.map((player) => ({
        id: player.id,
        name: player.name,
        jersey_number: player.jersey_number,
        position: player.position || 'CM',
        playable_positions: normalizePlayablePositions(player),
        profile_image_url: player.profile_image_url || null,
        appearances: player.appearances ?? 0,
        total_goals: player.total_goals ?? 0,
        total_assists: player.total_assists ?? 0,
        total_yellow_cards: player.total_yellow_cards ?? 0,
        total_red_cards: player.total_red_cards ?? 0,
        has_red_card: hasRedCard(player),
    })).filter((player) => !hasRedCard(player));

    const unassigned = [...allCandidates];
    const starters = [];

    const customSlots = activeCustomPreset?.slots || [];
    const slotsToApply = isCustomPreset ? customSlots.map((slot) => slot.position) : slots;

    for (const [entryIndex, slot] of slotsToApply.entries()) {
        const candidateIndex = unassigned.findIndex((player) => player.playable_positions.includes(slot));
        const pickedIndex = candidateIndex >= 0 ? candidateIndex : 0;
        const pickedPlayer = unassigned.splice(pickedIndex, 1)[0];

        if (!pickedPlayer) {
            continue;
        }

        const customCoords = customSlots[entryIndex]
            ? {
                x: Number(customSlots[entryIndex].x),
                y: Number(customSlots[entryIndex].y),
            }
            : null;
        const coords = customCoords || presetCoordinates[starters.length] || getDefaultCoords(slot, starters.length);

        starters.push({
            id: pickedPlayer.id,
            name: pickedPlayer.name,
            jersey_number: pickedPlayer.jersey_number,
            position: slot,
            playable_positions: pickedPlayer.playable_positions,
            profile_image_url: pickedPlayer.profile_image_url,
            appearances: pickedPlayer.appearances ?? 0,
            total_goals: pickedPlayer.total_goals ?? 0,
            total_assists: pickedPlayer.total_assists ?? 0,
            total_yellow_cards: pickedPlayer.total_yellow_cards ?? 0,
            total_red_cards: pickedPlayer.total_red_cards ?? 0,
            has_red_card: hasRedCard(pickedPlayer),
            pitch_x: coords.x,
            pitch_y: coords.y,
        });
    }

    starterEditor.value = starters;
    benchOrderMode.value = 'auto';
    benchSelected.value = orderBenchIds(unassigned.map((player) => player.id));
};

const addStarter = () => {
    if (!props.canManageSquad || !starterToAdd.value) {
        return;
    }

    if (starterEditor.value.length >= 11) {
        return;
    }

    const player = props.players.find((item) => item.id === Number(starterToAdd.value));
    if (!player) {
        return;
    }

    if (hasRedCard(player)) {
        showTeamToast('Player has a red card and cannot be selected.', 'error');
        return;
    }

    const playablePositions = normalizePlayablePositions(player);
    const selectedPosition = playablePositions[0] || player.position || 'CM';
    const coords = getDefaultCoords(selectedPosition, starterEditor.value.length);

    starterEditor.value.push({
        id: player.id,
        name: player.name,
        jersey_number: player.jersey_number,
        position: selectedPosition,
        leadership_role: player.leadership_role || null,
        playable_positions: playablePositions,
        profile_image_url: player.profile_image_url || null,
        appearances: player.appearances ?? 0,
        total_goals: player.total_goals ?? 0,
        total_assists: player.total_assists ?? 0,
        total_yellow_cards: player.total_yellow_cards ?? 0,
        total_red_cards: player.total_red_cards ?? 0,
        has_red_card: hasRedCard(player),
        pitch_x: coords.x,
        pitch_y: coords.y,
    });

    benchSelected.value = benchSelected.value.filter((id) => id !== player.id);
    starterToAdd.value = '';
};

const removeStarter = (playerId) => {
    if (!props.canManageSquad) {
        return;
    }

    if (captainId.value === playerId) {
        captainId.value = null;
    }

    if (viceCaptainId.value === playerId) {
        viceCaptainId.value = null;
    }

    starterEditor.value = starterEditor.value.filter((player) => player.id !== playerId);
};

const onPositionChange = (starter, index) => {
    const coords = getDefaultCoords(starter.position || 'CM', index);
    starter.pitch_x = coords.x;
    starter.pitch_y = coords.y;
};

const setDragging = (event, playerId) => {
    if (!props.canManageSquad) {
        return;
    }

    if (event.button !== 0) {
        return;
    }

    contextMenuVisible.value = false;
    contextStarterId.value = null;

    draggingId.value = playerId;
};

const stopDragging = () => {
    draggingId.value = null;
    spacingBlockedPlayerId.value = null;
};

const clamp = (value, min, max) => Math.max(min, Math.min(max, value));

const isTooCloseToAnotherPlayer = (x, y, currentPlayerId) => starterEditor.value.some((player) => {
    if (player.id === currentPlayerId) {
        return false;
    }

    const distance = Math.hypot(player.pitch_x - x, player.pitch_y - y);
    return distance < minPlayerDistance;
});

const onPitchMouseMove = (event) => {
    if (!props.canManageSquad || draggingId.value === null || !pitchRef.value) {
        return;
    }

    const rect = pitchRef.value.getBoundingClientRect();
    const rawX = ((event.clientX - rect.left) / rect.width) * 100;
    const rawY = ((event.clientY - rect.top) / rect.height) * 100;

    const nextX = clamp(Number(rawX.toFixed(2)), 10, 90);
    const nextY = clamp(Number(rawY.toFixed(2)), 8, 76);

    const starter = starterEditor.value.find((player) => player.id === draggingId.value);
    if (!starter) {
        return;
    }

    if (isTooCloseToAnotherPlayer(nextX, nextY, starter.id)) {
        spacingBlockedPlayerId.value = starter.id;
        spacingPulseKey.value += 1;

        if (spacingBlockedTimeout) {
            clearTimeout(spacingBlockedTimeout);
        }

        spacingBlockedTimeout = setTimeout(() => {
            spacingBlockedPlayerId.value = null;
        }, 220);

        return;
    }

    if (spacingBlockedPlayerId.value === starter.id) {
        spacingBlockedPlayerId.value = null;
    }

    starter.pitch_x = nextX;
    starter.pitch_y = nextY;
    lastDragTimestamp.value = Date.now();
};

const toggleBench = (playerId) => {
    if (!props.canManageSquad) {
        return;
    }

    if (benchSelected.value.includes(playerId)) {
        benchSelected.value = benchSelected.value.filter((id) => id !== playerId);

        if (benchOrderMode.value === 'auto') {
            benchSelected.value = orderBenchIds(benchSelected.value);
        }

        return;
    }

    const pickedPlayer = props.players.find((player) => player.id === playerId);
    if (hasRedCard(pickedPlayer)) {
        showTeamToast('Player has a red card and cannot be selected.', 'error');
        return;
    }

    if (benchSelected.value.length >= benchLimit) {
        return;
    }

    if (benchOrderMode.value === 'auto') {
        benchSelected.value = orderBenchIds([...benchSelected.value, playerId]);
        return;
    }

    benchSelected.value = [...benchSelected.value, playerId];
};

const setAutoBenchOrder = () => {
    benchOrderMode.value = 'auto';
    benchSelected.value = orderBenchIds(benchSelected.value);
};

const onBenchDragStart = (playerId) => {
    if (!props.canManageSquad) {
        return;
    }

    if (benchOrderMode.value === 'auto') {
        benchSelected.value = orderBenchIds(benchSelected.value);
    }

    benchOrderMode.value = 'manual';
    draggedBenchId.value = playerId;
};

const allowBenchDrop = (event) => {
    event.preventDefault();
};

const onBenchDrop = (slotIndex) => {
    if (!props.canManageSquad || draggedBenchId.value === null) {
        return;
    }

    const manualIds = [...benchSelected.value].slice(0, benchLimit);
    const fromIndex = manualIds.indexOf(draggedBenchId.value);

    if (fromIndex === -1) {
        draggedBenchId.value = null;
        return;
    }

    const [moved] = manualIds.splice(fromIndex, 1);
    const insertIndex = Math.min(slotIndex, manualIds.length);
    manualIds.splice(insertIndex, 0, moved);

    benchSelected.value = manualIds;
    draggedBenchId.value = null;
};

const onBenchDragEnd = () => {
    draggedBenchId.value = null;
};

const closeStarterContextMenu = () => {
    contextMenuVisible.value = false;
    contextStarterId.value = null;
};

const openStarterContextMenu = (event, starterId, isContextMenu = false) => {
    if (isContextMenu) {
        event.preventDefault();
    }

    event.stopPropagation();

    const menuWidth = 230;
    const menuHeight = 280;
    const padding = 12;

    const nextX = clamp(event.clientX + 6, padding, window.innerWidth - menuWidth - padding);
    const nextY = clamp(event.clientY + 6, padding, window.innerHeight - menuHeight - padding);

    contextStarterId.value = starterId;
    contextMenuX.value = nextX;
    contextMenuY.value = nextY;
    contextMenuVisible.value = true;
};

const onStarterClick = (event, starterId) => {
    if (Date.now() - lastDragTimestamp.value < 180) {
        return;
    }

    openStarterContextMenu(event, starterId, false);
};

const subStarterWithBench = (benchPlayerId) => {
    if (!props.canManageSquad || contextStarterId.value === null) {
        return;
    }

    const starterIndex = starterEditor.value.findIndex((player) => player.id === contextStarterId.value);
    const outgoingStarter = starterEditor.value[starterIndex];
    const incomingBench = props.players.find((player) => player.id === benchPlayerId);

    if (starterIndex === -1 || !outgoingStarter || !incomingBench) {
        closeStarterContextMenu();
        return;
    }

    if (hasRedCard(incomingBench)) {
        showTeamToast('Player has a red card and cannot be subbed in.', 'error');
        return;
    }

    const incomingPlayable = normalizePlayablePositions(incomingBench);
    if (!incomingPlayable.includes(outgoingStarter.position)) {
        return;
    }

    const keepsCurrentSlot = incomingPlayable.includes(outgoingStarter.position);
    const incomingPosition = keepsCurrentSlot
        ? outgoingStarter.position
        : (incomingPlayable[0] || incomingBench.position || 'CM');

    const fallbackCoords = getDefaultCoords(incomingPosition, starterIndex);
    const incomingCoords = keepsCurrentSlot
        ? { x: outgoingStarter.pitch_x, y: outgoingStarter.pitch_y }
        : fallbackCoords;

    starterEditor.value.splice(starterIndex, 1, {
        id: incomingBench.id,
        name: incomingBench.name,
        jersey_number: incomingBench.jersey_number,
        position: incomingPosition,
        leadership_role: incomingBench.leadership_role || null,
        playable_positions: incomingPlayable,
        profile_image_url: incomingBench.profile_image_url || null,
        appearances: incomingBench.appearances ?? 0,
        total_goals: incomingBench.total_goals ?? 0,
        total_assists: incomingBench.total_assists ?? 0,
        total_yellow_cards: incomingBench.total_yellow_cards ?? 0,
        total_red_cards: incomingBench.total_red_cards ?? 0,
        has_red_card: hasRedCard(incomingBench),
        pitch_x: incomingCoords.x,
        pitch_y: incomingCoords.y,
    });

    if (captainId.value === outgoingStarter.id) {
        captainId.value = incomingBench.id;
    }

    if (viceCaptainId.value === outgoingStarter.id) {
        viceCaptainId.value = incomingBench.id;
    }

    if (benchOrderMode.value === 'auto') {
        const withoutIncoming = benchSelected.value.filter((id) => id !== incomingBench.id);
        benchSelected.value = orderBenchIds([...withoutIncoming, outgoingStarter.id]);
    } else {
        benchSelected.value = benchSelected.value
            .map((id) => (id === incomingBench.id ? outgoingStarter.id : id))
            .slice(0, benchLimit);
    }

    closeStarterContextMenu();
};

const canBenchPlayerCoverStarterRole = (benchPlayer) => {
    if (!benchPlayer || !contextStarter.value) {
        return false;
    }

    return normalizePlayablePositions(benchPlayer).includes(contextStarter.value.position);
};

const setPresetMessage = (message) => {
    presetMessage.value = message;

    if (presetMessageTimeout) {
        clearTimeout(presetMessageTimeout);
    }

    presetMessageTimeout = setTimeout(() => {
        presetMessage.value = '';
    }, 2600);
};

const createPresetFromCurrentLayout = () => {
    if (!props.canManageSquad) {
        return;
    }

    if (starterEditor.value.length !== 11) {
        setPresetMessage('Set exactly 11 starters before creating a preset.');
        return;
    }

    const trimmedName = newPresetName.value.trim();
    const presetName = trimmedName.length > 0 ? trimmedName : `Custom ${customPresets.value.length + 1}`;
    const presetId = `${Date.now()}`;

    const slots = starterEditor.value.map((starter) => ({
        position: starter.position || 'CM',
        x: Number(starter.pitch_x.toFixed(2)),
        y: Number(starter.pitch_y.toFixed(2)),
    }));

    customPresets.value = [
        ...customPresets.value,
        {
            id: presetId,
            name: presetName,
            slots,
        },
    ].slice(-12);

    selectedFormation.value = `custom:${presetId}`;
    newPresetName.value = '';
    setPresetMessage(`Preset "${presetName}" saved.`);
};

const removeSelectedCustomPreset = () => {
    if (!props.canManageSquad || !selectedCustomPresetId.value) {
        return;
    }

    const preset = customPresets.value.find((item) => item.id === selectedCustomPresetId.value);
    customPresets.value = customPresets.value.filter((item) => item.id !== selectedCustomPresetId.value);
    selectedFormation.value = '4-3-3';
    setPresetMessage(`Preset "${preset?.name || 'Custom'}" deleted.`);
};

onMounted(() => {
    const storedMode = window.sessionStorage.getItem(benchOrderModeStorageKey);
    if (storedMode === 'manual' || storedMode === 'auto') {
        benchOrderMode.value = storedMode;
    }

    if (benchOrderMode.value === 'auto') {
        benchSelected.value = orderBenchIds(benchSelected.value);
    }

    const rawCustomPresets = window.localStorage.getItem(customPresetStorageKey);
    if (customPresets.value.length === 0 && rawCustomPresets) {
        try {
            const parsed = JSON.parse(rawCustomPresets);
            if (Array.isArray(parsed)) {
                customPresets.value = parsed.filter((preset) => (
                    preset
                    && typeof preset.id === 'string'
                    && typeof preset.name === 'string'
                    && Array.isArray(preset.slots)
                ));
            }
        } catch {
            customPresets.value = [];
        }
    }
});

watch(benchOrderMode, (mode) => {
    window.sessionStorage.setItem(benchOrderModeStorageKey, mode);
});

watch(customPresets, (presets) => {
    window.localStorage.setItem(customPresetStorageKey, JSON.stringify(presets));
}, { deep: true });

const resetEditor = () => {
    starterEditor.value = props.starters.map((player) => ({
        id: player.id,
        name: player.name,
        jersey_number: player.jersey_number,
        position: player.position || 'CM',
        leadership_role: player.leadership_role || null,
        playable_positions: normalizePlayablePositions(player),
        profile_image_url: player.profile_image_url || null,
        appearances: player.appearances ?? 0,
        total_goals: player.total_goals ?? 0,
        total_assists: player.total_assists ?? 0,
        total_yellow_cards: player.total_yellow_cards ?? 0,
        total_red_cards: player.total_red_cards ?? 0,
        has_red_card: hasRedCard(player),
        pitch_x: Number(player.pitch_x),
        pitch_y: Number(player.pitch_y),
    }));
    benchOrderMode.value = 'auto';
    benchSelected.value = orderBenchIds(props.bench.map((player) => player.id));
    captainId.value = props.captainId ?? null;
    viceCaptainId.value = props.viceCaptainId ?? null;
    starterToAdd.value = '';
};

const saveSquad = () => {
    form.starters = currentSquadPayload.value.starters;
    form.bench = currentSquadPayload.value.bench;
    form.captain_id = currentSquadPayload.value.captain_id;
    form.vice_captain_id = currentSquadPayload.value.vice_captain_id;
    form.formation_presets = customPresets.value;

    form.put(route('team.squad.update'), {
        onSuccess: () => {
            showTeamToast('Team setup saved.', 'success');
            initialSquadSignature.value = serializePayload(currentSquadPayload.value);
        },
        onError: () => {
            showTeamToast('Could not save team setup. Check errors and retry.', 'error');
        },
    });
};
</script>

<template>
    <Head title="Team" />

    <AuthenticatedLayout>
        <div class="pt-2 pb-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8" @click="closeStarterContextMenu">
                <button
                    v-if="canManageSquad && hasUnsavedSquadChanges"
                    type="button"
                    class="fixed bottom-24 right-4 z-50 rounded-full bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-[0_8px_24px_rgba(16,185,129,0.45)] transition hover:bg-emerald-500 disabled:cursor-not-allowed disabled:opacity-70"
                    :disabled="form.processing"
                    @click="saveSquad"
                >
                    {{ form.processing ? 'Saving...' : 'Save Team Setup' }}
                </button>

                <InlineToast :visible="savedToastVisible" :type="savedToastType" :message="savedToastMessage" @close="hideTeamToast" />

                <section class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm sm:p-6">
                    <div
                        ref="pitchRef"
                        class="relative mx-auto h-[62vh] min-h-[500px] w-full max-w-3xl overflow-hidden rounded-2xl border-4 border-emerald-300 bg-center bg-cover bg-no-repeat"
                        style="background-image: url('/img/football-half-pitch.svg');"
                        @mousemove="onPitchMouseMove"
                        @mouseup="stopDragging"
                        @mouseleave="stopDragging"
                    >
                        <div
                            v-for="player in starterEditor"
                            :key="`starter-${player.id}`"
                            class="absolute -translate-x-1/2 -translate-y-1/2"
                            :style="{ left: `${player.pitch_x}%`, top: `${player.pitch_y}%` }"
                        >
                            <div
                                class="flex flex-col items-center"
                                :class="canManageSquad ? 'cursor-grab active:cursor-grabbing' : ''"
                                @mousedown="setDragging($event, player.id)"
                                @click="onStarterClick($event, player.id)"
                                @contextmenu="openStarterContextMenu($event, player.id, true)"
                            >
                                <div class="relative">
                                    <img :src="shirtImage" class="h-11 w-11 drop-shadow" alt="shirt marker">
                                    <span
                                        v-if="spacingBlockedPlayerId === player.id"
                                        :key="`pulse-${player.id}-${spacingPulseKey}`"
                                        class="pointer-events-none absolute -inset-1 rounded-full border-2 border-amber-300 collision-pulse"
                                    />
                                    <span class="absolute -right-1 -top-1 rounded-full bg-emerald-900 px-1.5 py-0.5 text-[10px] font-bold text-white shadow">{{ player.jersey_number || '-' }}</span>
                                    <span
                                        v-if="designationLabel(player.id)"
                                        class="absolute -left-1 -top-1 rounded-full px-1.5 py-0.5 text-[9px] font-black"
                                        :class="designationClass(player.id)"
                                    >
                                        {{ designationLabel(player.id) }}
                                    </span>
                                </div>
                                <p class="mt-1 max-w-[92px] truncate rounded border border-emerald-700/60 bg-emerald-950/85 px-1.5 py-0.5 text-center text-[10px] font-semibold text-emerald-100">{{ formatPlayerDisplayName(player.name) }}</p>
                                <p class="mt-0.5 rounded border border-amber-300/45 bg-black/75 px-1.5 py-0.5 text-[10px] font-bold text-amber-300">{{ player.position || 'POS' }}</p>
                                <p v-if="player.has_red_card" class="mt-0.5 rounded bg-red-100 px-1.5 py-0.5 text-[9px] font-bold text-red-700">Suspended</p>
                            </div>
                        </div>

                        <div
                            v-if="contextMenuVisible"
                            class="fixed z-[60] w-64 rounded-lg border border-emerald-300 bg-white p-2 shadow-xl"
                            :style="{ left: `${contextMenuX}px`, top: `${contextMenuY}px` }"
                            @click.stop
                        >
                            <p class="mb-1 px-1 text-[11px] font-semibold text-emerald-800">
                                {{ contextStarter ? formatPlayerDisplayName(contextStarter.name) : 'Starter' }}
                            </p>
                            <div class="mb-2 grid grid-cols-2 gap-1 rounded-md border border-emerald-200 bg-emerald-50 p-2 text-[10px] text-emerald-800">
                                <p>Apps: <span class="font-semibold">{{ contextStarterStats?.appearances ?? 0 }}</span></p>
                                <p>Goals: <span class="font-semibold">{{ contextStarterStats?.total_goals ?? 0 }}</span></p>
                                <p>Assists: <span class="font-semibold">{{ contextStarterStats?.total_assists ?? 0 }}</span></p>
                                <p>Yellow: <span class="font-semibold">{{ contextStarterStats?.total_yellow_cards ?? 0 }}</span></p>
                                <p>Red: <span class="font-semibold">{{ contextStarterStats?.total_red_cards ?? 0 }}</span></p>
                            </div>

                            <p class="mb-2 px-1 text-[10px] text-emerald-600">
                                {{ canManageSquad ? `Sub out for ${contextStarter?.position || 'role'} (compatible only)` : 'Player quick stats' }}
                            </p>

                            <div v-if="canManageSquad" class="mb-2 grid grid-cols-3 gap-1">
                                <button
                                    type="button"
                                    class="rounded-md border border-amber-300 bg-amber-50 px-2 py-1 text-[10px] font-semibold text-amber-700 hover:bg-amber-100"
                                    @click="setLeadershipResponsibility('captain')"
                                >
                                    Set C
                                </button>
                                <button
                                    type="button"
                                    class="rounded-md border border-sky-300 bg-sky-50 px-2 py-1 text-[10px] font-semibold text-sky-700 hover:bg-sky-100"
                                    @click="setLeadershipResponsibility('vice_captain')"
                                >
                                    Set VC
                                </button>
                                <button
                                    type="button"
                                    class="rounded-md border border-slate-300 bg-slate-50 px-2 py-1 text-[10px] font-semibold text-slate-700 hover:bg-slate-100"
                                    @click="clearLeadershipForContext"
                                >
                                    Clear
                                </button>
                            </div>

                            <div v-if="canManageSquad && compatibleBenchPlayers.length > 0" class="space-y-1">
                                <div
                                    v-for="benchPlayer in compatibleBenchPlayers"
                                    :key="`context-sub-${benchPlayer.id}`"
                                    class="rounded-md border border-emerald-200 px-2 py-1"
                                >
                                    <button
                                        type="button"
                                        class="w-full text-left text-[11px] font-semibold text-emerald-800 hover:text-emerald-900"
                                        @click="subStarterWithBench(benchPlayer.id)"
                                    >
                                        #{{ benchPlayer.jersey_number || '-' }} {{ formatPlayerDisplayName(benchPlayer.name) }}
                                    </button>
                                    <p class="mt-0.5 text-[10px] text-emerald-600">Apps {{ benchPlayer.appearances ?? 0 }} · G {{ benchPlayer.total_goals ?? 0 }} · A {{ benchPlayer.total_assists ?? 0 }}</p>
                                </div>
                            </div>
                            <p v-else-if="canManageSquad" class="px-1 py-1 text-[11px] text-amber-700">No bench players currently fit this role.</p>

                            <button
                                type="button"
                                class="mt-2 w-full rounded-md border border-emerald-200 bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-700 hover:bg-emerald-100"
                                @click="closeStarterContextMenu"
                            >
                                Close
                            </button>
                        </div>

                        <div v-if="starterEditor.length === 0" class="absolute inset-0 flex items-center justify-center">
                            <p class="rounded-full bg-white/90 px-4 py-2 text-sm font-semibold text-emerald-700">No starters selected yet.</p>
                        </div>
                    </div>

                    <p v-if="canManageSquad" class="mt-3 text-xs text-emerald-700">Coach/Admin: drag player markers to fine tune position, then click a player for quick stats and role-based substitutions.</p>
                    <p v-if="spacingBlockedPlayerId !== null" class="mt-1 text-xs font-semibold text-amber-700">Players are too close — move slightly away to place.</p>
                </section>

                <section class="rounded-xl border border-emerald-200 bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-emerald-900">Bench Strip</h3>
                        <button
                            v-if="canManageSquad"
                            type="button"
                            class="rounded-md border border-emerald-300 bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
                            @click="setAutoBenchOrder"
                        >
                            Auto Order
                        </button>
                    </div>
                    <div class="overflow-x-auto pb-2">
                        <div class="grid min-w-[560px] grid-cols-4 gap-3">
                            <div
                                v-for="(player, index) in benchSlots"
                                :key="`bench-slot-${index}`"
                                class="rounded-xl border px-3 py-2 text-center"
                                :class="player ? 'border-emerald-200 bg-emerald-50' : 'border-dashed border-emerald-300 bg-emerald-50/50'"
                                @dragover="allowBenchDrop"
                                @drop="onBenchDrop(index)"
                            >
                                <template v-if="player">
                                    <div class="relative mx-auto w-fit">
                                        <img
                                            :src="shirtImage"
                                            class="mx-auto h-10 w-10"
                                            alt="bench shirt"
                                            :draggable="canManageSquad"
                                            @dragstart="onBenchDragStart(player.id)"
                                            @dragend="onBenchDragEnd"
                                        >
                                        <span class="absolute -right-1 -top-1 rounded-full bg-emerald-900 px-1 py-0 text-[9px] font-bold text-white">{{ player.jersey_number || '-' }}</span>
                                        <span
                                            v-if="canManageSquad"
                                            class="absolute -left-1 -top-1 rounded bg-white/60 px-1 py-0.5 text-[9px] font-bold text-emerald-700 shadow-sm"
                                        >
                                            ⋮⋮
                                        </span>
                                    </div>
                                    <p class="mt-1 truncate text-[11px] font-semibold text-emerald-900">{{ formatPlayerDisplayName(player.name) }}</p>
                                    <p class="text-[10px] font-bold text-emerald-700">{{ player.position || 'POS' }}</p>
                                    <p v-if="player.has_red_card" class="text-[10px] font-semibold text-red-700">Suspended</p>
                                    <p class="mt-0.5 text-[10px] text-emerald-600">Sub {{ index + 1 }}</p>
                                </template>

                                <template v-else>
                                    <div class="mx-auto mt-1 h-10 w-10 rounded-full border border-dashed border-emerald-300" />
                                    <p class="mt-2 text-[11px] font-semibold text-emerald-700">Empty Slot</p>
                                    <p class="text-[10px] text-emerald-600">Sub {{ index + 1 }}</p>
                                </template>
                            </div>
                        </div>
                    </div>
                    <p class="mt-2 text-xs text-emerald-700">Bench order mode: <span class="font-semibold">{{ benchOrderMode === 'auto' ? 'Auto' : 'Manual (drag active)' }}</span></p>
                </section>

                <section v-if="canManageSquad" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm sm:p-6">
                    <div class="mb-4 flex items-center justify-between">
                        <h3 class="text-lg font-bold text-emerald-900">Manage Team (Coach/Admin)</h3>
                        <span class="text-xs font-semibold text-emerald-700">Set starters, positions, and substitutes</span>
                    </div>

                    <div class="mb-4 rounded-lg border border-emerald-300 bg-emerald-100/60 p-3">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-end">
                            <div class="w-full sm:max-w-xs">
                                <label class="text-xs font-semibold text-emerald-700">Formation Preset</label>
                                <select v-model="selectedFormation" class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                    <option v-for="option in formationOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                                </select>
                            </div>
                            <SecondaryButton type="button" @click="applyFormation">Apply Preset</SecondaryButton>
                            <button
                                v-if="selectedCustomPresetId"
                                type="button"
                                class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 hover:bg-red-100"
                                @click="removeSelectedCustomPreset"
                            >
                                Delete Custom
                            </button>
                        </div>
                        <div class="mt-2 flex flex-col gap-2 sm:flex-row sm:items-center">
                            <input
                                v-model="newPresetName"
                                type="text"
                                class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500 sm:max-w-xs"
                                placeholder="New preset name"
                            >
                            <button
                                type="button"
                                class="rounded-md border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-700 hover:bg-emerald-100"
                                @click="createPresetFromCurrentLayout"
                            >
                                Save Current as Preset
                            </button>
                        </div>
                        <p class="mt-2 text-xs text-amber-700">Preset assignment picks players who can play each slot first, then fills remaining slots with available players.</p>
                        <p v-if="presetMessage" class="mt-1 text-xs font-semibold text-emerald-700">{{ presetMessage }}</p>
                    </div>

                    <div class="grid gap-6 lg:grid-cols-2">
                        <div>
                            <h4 class="mb-3 text-sm font-bold uppercase tracking-wide text-emerald-700">Main Squad (11)</h4>
                        <p v-if="captainId || viceCaptainId" class="mt-2 text-xs text-emerald-700">
                            Leadership: <span v-if="captainId" class="font-semibold text-amber-700">C assigned</span><span v-if="captainId && viceCaptainId"> · </span><span v-if="viceCaptainId" class="font-semibold text-sky-700">VC assigned</span>
                        </p>
                            <div class="space-y-2 rounded-lg border border-emerald-200 bg-white p-3">
                                <div v-if="starterEditor.length === 0" class="text-sm text-emerald-700">No starters selected.</div>
                                <div v-for="(starter, index) in starterEditor" :key="`starter-editor-${starter.id}`" class="rounded-md border border-emerald-200 p-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <img
                                                :src="getPlayerAvatar(starter)"
                                                class="h-8 w-8 rounded-full border border-emerald-200 object-cover"
                                                :alt="starter.name"
                                                @error="onAvatarError"
                                            >
                                            <div>
                                                <p class="text-sm font-semibold text-emerald-900">
                                                    #{{ starter.jersey_number || '-' }} {{ formatPlayerDisplayName(starter.name) }}
                                                    <span v-if="designationLabel(starter.id)" class="ms-1 rounded-full px-1.5 py-0.5 text-[9px] font-black" :class="designationClass(starter.id)">{{ designationLabel(starter.id) }}</span>
                                                </p>
                                                <p v-if="starter.has_red_card" class="text-[10px] font-semibold text-red-700">Suspended</p>
                                            </div>
                                        </div>
                                        <button type="button" class="text-xs font-semibold text-red-600 hover:text-red-500" @click="removeStarter(starter.id)">Remove</button>
                                    </div>
                                    <div class="mt-2 grid grid-cols-2 gap-2">
                                        <select
                                            v-model="starter.position"
                                            class="rounded-md border-gray-300 text-xs shadow-sm focus:border-emerald-500 focus:ring-emerald-500"
                                            @change="onPositionChange(starter, index)"
                                        >
                                            <option v-for="position in getStarterPositionOptions(starter)" :key="position" :value="position">{{ position }}</option>
                                        </select>
                                        <div class="rounded-md bg-emerald-50 px-2 py-2 text-xs text-emerald-700">
                                            X: {{ starter.pitch_x.toFixed(1) }}% · Y: {{ starter.pitch_y.toFixed(1) }}%
                                        </div>
                                    </div>
                                    <p class="mt-2 text-xs text-emerald-600">Playable: {{ getStarterPositionOptions(starter).join(', ') }}</p>
                                </div>
                            </div>

                            <div class="mt-3">
                                <label class="text-xs font-semibold text-emerald-700">Add starter</label>
                                <div class="mt-1 flex gap-2">
                                    <select v-model="starterToAdd" class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-emerald-500 focus:ring-emerald-500">
                                        <option value="">Select player</option>
                                        <option v-for="player in availableStarterCandidates" :key="`starter-candidate-${player.id}`" :value="String(player.id)">
                                            #{{ player.jersey_number || '-' }} {{ formatPlayerDisplayName(player.name) }} ({{ normalizePlayablePositions(player).join('/') }})
                                        </option>
                                    </select>
                                    <SecondaryButton type="button" @click="addStarter">Add</SecondaryButton>
                                </div>
                            </div>
                            <p class="mt-2 text-xs text-emerald-700">Selected starters: {{ starterEditor.length }}/11</p>
                        </div>

                        <div>
                            <h4 class="mb-3 text-sm font-bold uppercase tracking-wide text-emerald-700">Substitutes / Bench</h4>
                            <div class="max-h-[420px] space-y-2 overflow-y-auto rounded-lg border border-emerald-200 bg-white p-3">
                                <label
                                    v-for="player in availableBenchCandidates"
                                    :key="`bench-selector-${player.id}`"
                                    class="flex cursor-pointer items-center justify-between rounded-md px-2 py-2 hover:bg-emerald-50"
                                >
                                    <div>
                                        <p class="text-sm font-semibold text-emerald-900">
                                            #{{ player.jersey_number || '-' }} {{ formatPlayerDisplayName(player.name) }}
                                            <span v-if="designationLabel(player.id)" class="ms-1 rounded-full px-1.5 py-0.5 text-[9px] font-black" :class="designationClass(player.id)">{{ designationLabel(player.id) }}</span>
                                        </p>
                                        <p class="text-xs text-emerald-700">{{ normalizePlayablePositions(player).join(', ') }}</p>
                                        <p v-if="player.has_red_card" class="text-[10px] font-semibold text-red-700">Suspended</p>
                                    </div>
                                    <input
                                        type="checkbox"
                                        :checked="benchSelected.includes(player.id)"
                                        :disabled="!benchSelected.includes(player.id) && benchSelected.length >= benchLimit"
                                        class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                                        @change="toggleBench(player.id)"
                                    >
                                </label>
                            </div>
                            <p class="mt-2 text-xs text-emerald-700">Bench slots: {{ benchSelected.length }}/{{ benchLimit }} ({{ benchOrderMode === 'auto' ? 'auto-ordered' : 'manual order' }})</p>
                        </div>
                    </div>

                    <InputError class="mt-3" :message="form.errors.starters || form.errors.bench" />
                    <InputError class="mt-1" :message="form.errors.captain_id || form.errors.vice_captain_id" />

                    <div class="mt-5 flex justify-end gap-2">
                        <SecondaryButton @click="resetEditor">Reset</SecondaryButton>
                        <PrimaryButton :disabled="form.processing || starterEditor.length === 0 || starterEditor.length > 11" @click="saveSquad">
                            Save Team Setup
                        </PrimaryButton>
                    </div>
                </section>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
@keyframes collisionPulse {
    0% {
        transform: scale(0.94);
        opacity: 0.9;
    }

    70% {
        transform: scale(1.08);
        opacity: 0.45;
    }

    100% {
        transform: scale(1.12);
        opacity: 0;
    }
}

.collision-pulse {
    animation: collisionPulse 280ms ease-out 1;
}
</style>
