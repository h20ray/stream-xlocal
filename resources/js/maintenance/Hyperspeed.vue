<template>
    <div
        ref="hyperspeedContainer"
        class="hyperspeed-container"
        @mousedown="onMouseDown"
        @mouseup="onMouseUp"
        @mouseleave="onMouseUp"
        @touchstart.passive="onMouseDown"
        @touchend.passive="onMouseUp"
    >
        <canvas ref="canvasRef" class="block h-full w-full" />
    </div>
</template>

<script setup lang="ts">
import { Mesh, Program, Renderer, Triangle, Vec2 } from 'ogl';
import { onMounted, onUnmounted, useTemplateRef, watch } from 'vue';

export interface HyperspeedColors {
    roadColor?: number;
    islandColor?: number;
    background?: number;
    shoulderLines?: number;
    brokenLines?: number;
    leftCars?: number[];
    rightCars?: number[];
    sticks?: number;
}

export interface HyperspeedOptions {
    onSpeedUp?: (ev?: Event) => void;
    onSlowDown?: (ev?: Event) => void;
    distortion?: string;
    length?: number;
    roadWidth?: number;
    islandWidth?: number;
    lanesPerRoad?: number;
    fov?: number;
    fovSpeedUp?: number;
    speedUp?: number;
    carLightsFade?: number;
    totalSideLightSticks?: number;
    lightPairsPerRoadWay?: number;
    colors?: HyperspeedColors;
}

interface HyperspeedProps {
    effectOptions?: Partial<HyperspeedOptions>;
}

const props = withDefaults(defineProps<HyperspeedProps>(), {
    effectOptions: () => ({}),
});

const hyperspeedContainer = useTemplateRef<HTMLDivElement>(
    'hyperspeedContainer',
);
const canvasRef = useTemplateRef<HTMLCanvasElement>('canvasRef');

let renderer: Renderer | null = null;
let program: Program | null = null;
let mesh: Mesh | null = null;
let animationFrameId: number | null = null;
let startTime = 0;
let isSpeedingUp = false;
let currentSpeedMultiplier = 1.0;

function hexToVec3(hex: number): [number, number, number] {
    const r = ((hex >> 16) & 255) / 255;
    const g = ((hex >> 8) & 255) / 255;
    const b = (hex & 255) / 255;

    return [r, g, b];
}

const vertexShader = `
attribute vec2 position;
varying vec2 vUv;
void main() {
    vUv = position * 0.5 + 0.5;
    gl_Position = vec4(position, 0.0, 1.0);
}
`;

const fragmentShader = `
#ifdef GL_ES
precision highp float;
#endif

uniform vec2 uResolution;
uniform float uTime;
uniform float uSpeedMultiplier;
uniform vec3 uLeftCarColor1;
uniform vec3 uLeftCarColor2;
uniform vec3 uRightCarColor1;
uniform vec3 uRightCarColor2;
uniform vec3 uSticksColor;
uniform vec3 uShoulderColor;
uniform vec3 uBrokenLinesColor;

varying vec2 vUv;

// Curving road distortion
vec2 getRoadDistortion(float z, float t) {
    float x = sin(z * 0.008 + t * 0.4) * 22.0 + sin(z * 0.003 - t * 0.2) * 35.0;
    float y = cos(z * 0.006 + t * 0.3) * 6.0;
    return vec2(x, y);
}

void main() {
    vec2 fragCoord = gl_FragCoord.xy;
    vec2 uv = (fragCoord - 0.5 * uResolution) / uResolution.y;

    // Camera perspective parameters
    vec3 camPos = vec3(0.0, 3.2, 0.0);
    vec3 camDir = normalize(vec3(0.0, -0.08, -1.0));
    vec3 camRight = normalize(cross(camDir, vec3(0.0, 1.0, 0.0)));
    vec3 camUp = cross(camRight, camDir);

    float fov = 1.15;
    vec3 rayDir = normalize(camRight * uv.x * fov + camUp * uv.y * fov + camDir);

    vec3 finalColor = vec3(0.002, 0.003, 0.006); // Deep space background

    if (rayDir.y < 0.0) {
        // Intersect ground plane y = 0
        float tGround = -camPos.y / rayDir.y;
        if (tGround > 0.0 && tGround < 500.0) {
            vec3 hitPos = camPos + rayDir * tGround;
            float zDist = -hitPos.z;

            // Apply curving road offset
            vec2 roadOffset = getRoadDistortion(zDist, uTime);
            float roadX = hitPos.x - roadOffset.x;

            float roadHalfWidth = 14.0;
            float islandHalfWidth = 1.2;

            float fog = clamp(exp(-zDist * 0.0065), 0.0, 1.0);

            if (abs(roadX) < roadHalfWidth) {
                // Road base color
                vec3 roadCol = vec3(0.03, 0.035, 0.045);

                // Center island
                if (abs(roadX) < islandHalfWidth) {
                    roadCol = vec3(0.015, 0.015, 0.02);
                } else {
                    // Outer shoulder lines
                    float shoulderDist = abs(abs(roadX) - (roadHalfWidth - 0.3));
                    if (shoulderDist < 0.22) {
                        roadCol = mix(roadCol, uShoulderColor * 1.8, smoothstep(0.22, 0.05, shoulderDist));
                    }

                    // Inner shoulder lines
                    float innerShoulderDist = abs(abs(roadX) - (islandHalfWidth + 0.3));
                    if (innerShoulderDist < 0.18) {
                        roadCol = mix(roadCol, uShoulderColor * 1.5, smoothstep(0.18, 0.04, innerShoulderDist));
                    }

                    // Dashed lane lines
                    float laneWidth = (roadHalfWidth - islandHalfWidth - 0.6) / 3.0;
                    float relX = (abs(roadX) - (islandHalfWidth + 0.3));
                    float laneIdx = floor(relX / laneWidth);
                    float laneFrac = fract(relX / laneWidth);

                    if (laneIdx >= 0.0 && laneIdx < 2.0) {
                        float distToDivider = abs(laneFrac * laneWidth - laneWidth);
                        if (distToDivider < 0.12) {
                            float dashPhase = mod(zDist + uTime * 60.0 * uSpeedMultiplier, 12.0);
                            if (dashPhase < 6.0) {
                                roadCol = mix(roadCol, uBrokenLinesColor * 1.4, smoothstep(0.12, 0.02, distToDivider));
                            }
                        }
                    }
                }

                finalColor = mix(finalColor, roadCol, fog);
            }
        }
    }

    // Volumetric Neon Light Streaks & Light Sticks
    float timeSpeed = uTime * 70.0 * uSpeedMultiplier;
    
    // Raymarch light trails
    for (int i = 1; i <= 24; i++) {
        float fi = float(i);
        float zDepth = fi * 16.0 - mod(timeSpeed * 1.2, 16.0);
        if (zDepth > 2.0) {
            vec2 offset = getRoadDistortion(zDepth, uTime);
            
            // Oncoming Left Light Trails (Pink / Purple)
            float leftSpeed = timeSpeed * 1.8 + fi * 35.0;
            float leftZ = mod(leftSpeed, 380.0);
            vec2 leftOffset = getRoadDistortion(leftZ, uTime);
            float leftLaneX = - (3.5 + mod(fi * 3.7, 8.5)) + leftOffset.x;
            
            vec3 pLeft = vec3(leftLaneX, 0.4 + sin(fi) * 0.2, -leftZ);
            vec3 vLeft = pLeft - camPos;
            float projLeft = dot(vLeft, rayDir);
            if (projLeft > 0.0) {
                vec3 closestLeft = camPos + rayDir * projLeft;
                float dLeft = length(closestLeft - pLeft);
                float glowLeft = 0.14 / (dLeft * dLeft * 22.0 + 0.08);
                glowLeft *= exp(-leftZ * 0.007);
                vec3 cLeft = mix(uLeftCarColor1, uLeftCarColor2, sin(fi * 1.5) * 0.5 + 0.5);
                finalColor += cLeft * glowLeft * 0.85;
            }

            // Outgoing Right Light Trails (Cyan / Blue)
            float rightSpeed = -timeSpeed * 2.2 + fi * 42.0;
            float rightZ = mod(rightSpeed, 380.0);
            vec2 rightOffset = getRoadDistortion(rightZ, uTime);
            float rightLaneX = (3.5 + mod(fi * 4.1, 8.5)) + rightOffset.x;
            
            vec3 pRight = vec3(rightLaneX, 0.4 + cos(fi) * 0.2, -rightZ);
            vec3 vRight = pRight - camPos;
            float projRight = dot(vRight, rayDir);
            if (projRight > 0.0) {
                vec3 closestRight = camPos + rayDir * projRight;
                float dRight = length(closestRight - pRight);
                float glowRight = 0.14 / (dRight * dRight * 22.0 + 0.08);
                glowRight *= exp(-rightZ * 0.007);
                vec3 cRight = mix(uRightCarColor1, uRightCarColor2, cos(fi * 1.7) * 0.5 + 0.5);
                finalColor += cRight * glowRight * 0.85;
            }

            // Roadside Neon Light Sticks
            float stickZ = mod(fi * 20.0 - timeSpeed * 0.8, 380.0);
            vec2 stickOffset = getRoadDistortion(stickZ, uTime);
            
            // Left stick
            vec3 pStickL = vec3(-14.8 + stickOffset.x, 1.2, -stickZ);
            float projStickL = dot(pStickL - camPos, rayDir);
            if (projStickL > 0.0) {
                float dStickL = length((camPos + rayDir * projStickL) - pStickL);
                float stickGlowL = 0.08 / (dStickL * dStickL * 30.0 + 0.1);
                stickGlowL *= exp(-stickZ * 0.008);
                finalColor += uSticksColor * stickGlowL * 0.6;
            }

            // Right stick
            vec3 pStickR = vec3(14.8 + stickOffset.x, 1.2, -stickZ);
            float projStickR = dot(pStickR - camPos, rayDir);
            if (projStickR > 0.0) {
                float dStickR = length((camPos + rayDir * projStickR) - pStickR);
                float stickGlowR = 0.08 / (dStickR * dStickR * 30.0 + 0.1);
                stickGlowR *= exp(-stickZ * 0.008);
                finalColor += uSticksColor * stickGlowR * 0.6;
            }
        }
    }

    // Vignette & Tone Mapping
    float vignette = 1.0 - dot(uv, uv) * 0.45;
    finalColor *= clamp(vignette, 0.0, 1.0);

    // Filmic tone mapping & contrast
    finalColor = (finalColor * (2.51 * finalColor + 0.03)) / (finalColor * (2.43 * finalColor + 0.59) + 0.14);

    gl_FragColor = vec4(clamp(finalColor, 0.0, 1.0), 1.0);
}
`;

function onMouseDown(ev?: Event) {
    isSpeedingUp = true;
    props.effectOptions?.onSpeedUp?.(ev);
}

function onMouseUp(ev?: Event) {
    isSpeedingUp = false;
    props.effectOptions?.onSlowDown?.(ev);
}

function resize() {
    if (!canvasRef.value || !renderer || !program) {
        return;
    }

    const container =
        hyperspeedContainer.value || canvasRef.value.parentElement;

    if (!container) {
        return;
    }

    const width = container.clientWidth || window.innerWidth;
    const height = container.clientHeight || window.innerHeight;

    renderer.setSize(width, height);
    program.uniforms.uResolution.value.set(width, height);
}

function loop() {
    if (!renderer || !program || !mesh) {
        return;
    }

    const now = performance.now();
    const elapsedTime = (now - startTime) / 1000;

    const targetMultiplier = isSpeedingUp
        ? (props.effectOptions?.speedUp ?? 2.5)
        : 1.0;
    currentSpeedMultiplier +=
        (targetMultiplier - currentSpeedMultiplier) * 0.08;

    program.uniforms.uTime.value = elapsedTime;
    program.uniforms.uSpeedMultiplier.value = currentSpeedMultiplier;

    renderer.render({ scene: mesh });
    animationFrameId = requestAnimationFrame(loop);
}

function cleanup() {
    if (animationFrameId !== null) {
        cancelAnimationFrame(animationFrameId);
        animationFrameId = null;
    }

    window.removeEventListener('resize', resize);
}

onMounted(() => {
    if (!canvasRef.value) {
        return;
    }

    const canvas = canvasRef.value;
    const container = hyperspeedContainer.value || canvas.parentElement;

    if (!container) {
        return;
    }

    renderer = new Renderer({
        canvas,
        dpr: Math.min(
            typeof window !== 'undefined' ? window.devicePixelRatio || 1 : 1,
            2,
        ),
        alpha: false,
        antialias: false,
        powerPreference: 'high-performance',
    });

    const gl = renderer.gl;
    const geometry = new Triangle(gl);

    const colors = props.effectOptions?.colors || {};
    const leftCars = colors.leftCars || [0xd856bf, 0x6750a2];
    const rightCars = colors.rightCars || [0x03b3c3, 0x0e5ea5];
    const sticks = colors.sticks ?? 0x03b3c3;
    const shoulder = colors.shoulderLines ?? 0xffffff;
    const broken = colors.brokenLines ?? 0xffffff;

    program = new Program(gl, {
        vertex: vertexShader,
        fragment: fragmentShader,
        uniforms: {
            uTime: { value: 0 },
            uSpeedMultiplier: { value: 1.0 },
            uResolution: {
                value: new Vec2(
                    container.clientWidth || 800,
                    container.clientHeight || 600,
                ),
            },
            uLeftCarColor1: { value: hexToVec3(leftCars[0] ?? 0xd856bf) },
            uLeftCarColor2: { value: hexToVec3(leftCars[1] ?? 0x6750a2) },
            uRightCarColor1: { value: hexToVec3(rightCars[0] ?? 0x03b3c3) },
            uRightCarColor2: { value: hexToVec3(rightCars[1] ?? 0x0e5ea5) },
            uSticksColor: { value: hexToVec3(sticks) },
            uShoulderColor: { value: hexToVec3(shoulder) },
            uBrokenLinesColor: { value: hexToVec3(broken) },
        },
    });

    mesh = new Mesh(gl, { geometry, program });

    window.addEventListener('resize', resize);
    resize();

    startTime = performance.now();
    loop();
});

onUnmounted(() => {
    cleanup();
});

watch(
    () => props.effectOptions,
    () => {
        if (!program) {
            return;
        }

        const colors = props.effectOptions?.colors || {};
        const leftCars = colors.leftCars || [0xd856bf, 0x6750a2];
        const rightCars = colors.rightCars || [0x03b3c3, 0x0e5ea5];
        const sticks = colors.sticks ?? 0x03b3c3;
        const shoulder = colors.shoulderLines ?? 0xffffff;
        const broken = colors.brokenLines ?? 0xffffff;

        program.uniforms.uLeftCarColor1.value = hexToVec3(
            leftCars[0] ?? 0xd856bf,
        );
        program.uniforms.uLeftCarColor2.value = hexToVec3(
            leftCars[1] ?? 0x6750a2,
        );
        program.uniforms.uRightCarColor1.value = hexToVec3(
            rightCars[0] ?? 0x03b3c3,
        );
        program.uniforms.uRightCarColor2.value = hexToVec3(
            rightCars[1] ?? 0x0e5ea5,
        );
        program.uniforms.uSticksColor.value = hexToVec3(sticks);
        program.uniforms.uShoulderColor.value = hexToVec3(shoulder);
        program.uniforms.uBrokenLinesColor.value = hexToVec3(broken);
    },
    { deep: true },
);
</script>

<style scoped>
.hyperspeed-container {
    width: 100%;
    height: 100%;
    position: relative;
    overflow: hidden;
    cursor: pointer;
}
</style>
