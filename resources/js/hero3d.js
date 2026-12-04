/*
 * The landing page hero: a procedural 3D model of the thing the system does.
 *
 * A stack of thesis books, a magnifying glass, and a small comparison graph.
 * Nothing is downloaded as a model file — the geometry is built here, so the
 * scene works offline and the colours are the same two brand colours used in
 * the interface.
 *
 * Scroll drives the camera around the model; the pointer adds a small tilt.
 * Both are lerped, so motion is continuous rather than snapping to scroll
 * events. With reduced motion the model renders once and stays still.
 */

import * as THREE from 'three';

const NAVY = 0x073c73;
const NAVY_DEEP = 0x04213f;
const AZURE = 0x0b74d1;
const AZURE_LIGHT = 0x7cc0f2;
const PAPER = 0xfbf9f4;

export function initHero3D() {
    const mount = document.querySelector('[data-hero-3d]');

    if (!mount) {
        return;
    }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    let renderer;

    try {
        renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    } catch (error) {
        mount.dataset.hero3dFailed = 'true';

        return;
    }

    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.setClearColor(0x000000, 0);
    mount.appendChild(renderer.domElement);

    const scene = new THREE.Scene();

    const frustum = 5.4;
    const camera = new THREE.OrthographicCamera(-1, 1, 1, -1, 0.1, 100);
    camera.position.set(6.2, 5.4, 7.6);
    camera.lookAt(0, 0.35, 0);

    scene.add(new THREE.HemisphereLight(0xdcecff, NAVY_DEEP, 1.35));

    const key = new THREE.DirectionalLight(0xffffff, 2.4);
    key.position.set(4.5, 8, 5);
    key.castShadow = true;
    key.shadow.mapSize.set(1024, 1024);
    key.shadow.camera.near = 0.5;
    key.shadow.camera.far = 30;
    key.shadow.camera.left = -6;
    key.shadow.camera.right = 6;
    key.shadow.camera.top = 6;
    key.shadow.camera.bottom = -6;
    key.shadow.bias = -0.0008;
    key.shadow.radius = 3;
    scene.add(key);

    const rim = new THREE.DirectionalLight(AZURE_LIGHT, 1.1);
    rim.position.set(-5, 3, -4);
    scene.add(rim);

    const ground = new THREE.Mesh(
        new THREE.PlaneGeometry(24, 24),
        new THREE.ShadowMaterial({ opacity: 0.22 }),
    );
    ground.rotation.x = -Math.PI / 2;
    ground.position.y = -1.16;
    ground.receiveShadow = true;
    scene.add(ground);

    const rig = new THREE.Group();
    scene.add(rig);

    const solid = (color, roughness = 0.55, metalness = 0.06) => new THREE.MeshStandardMaterial({
        color,
        roughness,
        metalness,
    });

    const addMesh = (parent, geometry, material, position, rotation = null) => {
        const mesh = new THREE.Mesh(geometry, material);
        mesh.position.set(...position);
        if (rotation) {
            mesh.rotation.set(...rotation);
        }
        mesh.castShadow = true;
        mesh.receiveShadow = true;
        parent.add(mesh);

        return mesh;
    };

    /**
     * A book is two coloured covers with a pale page block between them. That
     * reads correctly from an isometric angle without any texture work.
     */
    const makeBook = (width, height, depth, color) => {
        const book = new THREE.Group();
        const cover = solid(color, 0.48);
        const pages = solid(PAPER, 0.85);

        addMesh(book, new THREE.BoxGeometry(width, height * 0.22, depth), cover, [0, height * 0.39, 0]);
        addMesh(book, new THREE.BoxGeometry(width * 0.94, height * 0.6, depth * 0.94), pages, [0, 0, 0]);
        addMesh(book, new THREE.BoxGeometry(width, height * 0.16, depth), cover, [0, -height * 0.39, 0]);

        return book;
    };

    const bottom = makeBook(2.6, 0.36, 1.85, NAVY_DEEP);
    bottom.position.set(0, -0.82, 0);
    bottom.rotation.y = -0.16;
    rig.add(bottom);

    const middle = makeBook(2.35, 0.32, 1.68, AZURE);
    middle.position.set(0.04, -0.48, 0.02);
    middle.rotation.y = 0.2;
    rig.add(middle);

    const top = makeBook(2.1, 0.28, 1.5, NAVY);
    top.position.set(-0.03, -0.18, -0.02);
    top.rotation.y = -0.05;
    rig.add(top);

    // Loose pages on the top book, each with a few ruled lines.
    const pages = new THREE.Group();
    pages.position.set(0.02, 0.02, 0.02);
    pages.rotation.y = 0.12;
    rig.add(pages);

    const lineMaterial = solid(AZURE_LIGHT, 0.9);

    for (let i = 0; i < 3; i++) {
        const sheet = new THREE.Group();
        sheet.position.set(i * 0.03 - 0.03, i * 0.035, i * -0.02);
        sheet.rotation.y = i * 0.06;
        pages.add(sheet);

        addMesh(sheet, new THREE.BoxGeometry(1.55, 0.02, 1.12), solid(0xffffff, 0.9), [0, 0, 0]);

        if (i === 2) {
            for (let line = 0; line < 4; line++) {
                addMesh(
                    sheet,
                    new THREE.BoxGeometry(line === 3 ? 0.6 : 1.05, 0.004, 0.045),
                    lineMaterial,
                    [-0.15, 0.013, -0.32 + line * 0.17],
                );
            }
        }
    }

    // The magnifying glass is the vetting step made visible.
    const lens = new THREE.Group();
    lens.position.set(0.62, 1.02, 0.42);
    lens.rotation.set(-0.85, 0.15, 0.2);
    rig.add(lens);

    addMesh(
        lens,
        new THREE.TorusGeometry(0.44, 0.058, 20, 56),
        solid(AZURE, 0.22, 0.45),
        [0, 0, 0],
    );

    addMesh(
        lens,
        new THREE.CircleGeometry(0.415, 56),
        new THREE.MeshStandardMaterial({
            color: 0xd6ecff,
            transparent: true,
            opacity: 0.3,
            roughness: 0.05,
            metalness: 0.1,
            side: THREE.DoubleSide,
        }),
        [0, 0, 0],
    );

    addMesh(
        lens,
        new THREE.CylinderGeometry(0.058, 0.05, 0.8, 20),
        solid(NAVY_DEEP, 0.35, 0.2),
        [0, -0.82, 0],
    );

    // A small comparison graph: candidate titles linked to the one being read.
    const nodes = [
        new THREE.Vector3(1.75, 0.55, -0.55),
        new THREE.Vector3(-1.55, 0.95, 0.5),
        new THREE.Vector3(1.15, 1.75, 0.95),
    ];

    const nodeMaterial = solid(AZURE_LIGHT, 0.3, 0.25);

    const nodeMeshes = nodes.map((position) => addMesh(
        rig,
        new THREE.SphereGeometry(0.085, 20, 20),
        nodeMaterial,
        position.toArray(),
    ));

    const linkGeometry = new THREE.BufferGeometry().setFromPoints([
        nodes[0], new THREE.Vector3(0.2, 0.3, 0),
        nodes[1], new THREE.Vector3(0.2, 0.3, 0),
        nodes[2], new THREE.Vector3(0.2, 0.3, 0),
    ]);

    rig.add(new THREE.LineSegments(
        linkGeometry,
        new THREE.LineBasicMaterial({ color: AZURE_LIGHT, transparent: true, opacity: 0.5 }),
    ));

    // ------------------------------------------------------------- motion

    const target = { rotationY: -0.32, rotationX: 0, lift: 0, pointerX: 0, pointerY: 0 };
    const current = { ...target };

    const hero = mount.closest('[data-hero]') ?? mount;

    const readScroll = () => {
        const rect = hero.getBoundingClientRect();
        const travel = Math.max(rect.height, 1);
        const progress = Math.min(Math.max(-rect.top / travel, 0), 1);

        target.rotationY = -0.32 + progress * 1.5;
        target.rotationX = progress * 0.22;
        target.lift = progress * -0.35;
    };

    readScroll();

    if (!reducedMotion) {
        window.addEventListener('scroll', readScroll, { passive: true });

        hero.addEventListener('pointermove', (event) => {
            const rect = hero.getBoundingClientRect();
            target.pointerX = ((event.clientX - rect.left) / rect.width - 0.5) * 0.45;
            target.pointerY = ((event.clientY - rect.top) / rect.height - 0.5) * 0.22;
        });

        hero.addEventListener('pointerleave', () => {
            target.pointerX = 0;
            target.pointerY = 0;
        });
    }

    const resize = () => {
        const { width, height } = mount.getBoundingClientRect();

        if (width === 0 || height === 0) {
            return;
        }

        const aspect = width / height;
        camera.left = (-frustum * aspect) / 2;
        camera.right = (frustum * aspect) / 2;
        camera.top = frustum / 2;
        camera.bottom = -frustum / 2;
        camera.updateProjectionMatrix();
        renderer.setSize(width, height);
    };

    resize();
    new ResizeObserver(resize).observe(mount);

    // Do not render a scene nobody can see.
    let visible = true;
    new IntersectionObserver((entries) => {
        visible = entries[0]?.isIntersecting ?? true;
    }, { threshold: 0 }).observe(mount);

    const clock = new THREE.Clock();

    const render = () => {
        const t = clock.getElapsedTime();

        current.rotationY += (target.rotationY + target.pointerX - current.rotationY) * 0.075;
        current.rotationX += (target.rotationX + target.pointerY - current.rotationX) * 0.075;
        current.lift += (target.lift - current.lift) * 0.075;

        rig.rotation.y = current.rotationY;
        rig.rotation.x = current.rotationX;
        rig.position.y = current.lift + Math.sin(t * 0.9) * 0.045;

        lens.rotation.z = 0.2 + Math.sin(t * 0.7) * 0.08;
        lens.position.y = 1.02 + Math.sin(t * 1.15) * 0.07;

        nodeMeshes.forEach((node, index) => {
            node.position.y = nodes[index].y + Math.sin(t * 1.1 + index * 1.7) * 0.07;
        });

        renderer.render(scene, camera);
    };

    if (reducedMotion) {
        rig.rotation.y = target.rotationY;
        renderer.render(scene, camera);

        return;
    }

    renderer.setAnimationLoop(() => {
        if (visible) {
            render();
        }
    });
}
