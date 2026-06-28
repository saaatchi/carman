class GlobalParticles {
    constructor(canvasId) {
        this.canvas = document.getElementById(canvasId);
        this.ctx = this.canvas ? this.canvas.getContext('2d') : null;
        this.particles = [];
        this.colors = [
            'rgba(46, 125, 50, 0.6)',   // سبز کارآونگ
            'rgba(21, 101, 192, 0.6)',  // آبی
            'rgba(56, 167, 170, 0.6)',  // فیروزه‌ای
            'rgba(198, 169, 97, 0.6)',  // طلایی
            'rgba(156, 39, 176, 0.5)'   // بنفش
        ];
        this.particleCount = 60;
        this.connectionDistance = 120;
    }

    init() {
        if (!this.canvas || !this.ctx) return;
        this.resize();
        window.addEventListener('resize', () => this.resize());

        for (let i = 0; i < this.particleCount; i++) {
            this.particles.push(new GlobalParticle(this));
        }

        this.animate();
    }

    resize() {
        this.canvas.width = window.innerWidth;
        this.canvas.height = window.innerHeight;
    }

    animate() {
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);

        this.particles.forEach(p => {
            p.update(this);
            p.draw(this);
        });

        // خطوط اتصال
        for (let i = 0; i < this.particles.length; i++) {
            for (let j = i + 1; j < this.particles.length; j++) {
                const dx = this.particles[i].x - this.particles[j].x;
                const dy = this.particles[i].y - this.particles[j].y;
                const distance = Math.sqrt(dx * dx + dy * dy);

                if (distance < this.connectionDistance) {
                    const opacity = (1 - distance / this.connectionDistance) * 0.3;
                    this.ctx.strokeStyle = `rgba(46, 125, 50, ${opacity})`;
                    this.ctx.lineWidth = 1;
                    this.ctx.beginPath();
                    this.ctx.moveTo(this.particles[i].x, this.particles[i].y);
                    this.ctx.lineTo(this.particles[j].x, this.particles[j].y);
                    this.ctx.stroke();
                }
            }
        }

        requestAnimationFrame(() => this.animate());
    }
}

class GlobalParticle {
    constructor(animation) {
        this.animation = animation;
        this.x = Math.random() * animation.canvas.width;
        this.y = Math.random() * animation.canvas.height;
        this.vx = (Math.random() - 0.5) * 0.4;
        this.vy = (Math.random() - 0.5) * 0.4;
        this.radius = Math.random() * 4 + 2;
        this.color = animation.colors[Math.floor(Math.random() * animation.colors.length)];
        this.glowIntensity = Math.random() * 15 + 10;
    }

    update(animation) {
        this.x += this.vx;
        this.y += this.vy;

        if (this.x < 0 || this.x > animation.canvas.width) this.vx *= -1;
        if (this.y < 0 || this.y > animation.canvas.height) this.vy *= -1;

        this.x = Math.max(0, Math.min(animation.canvas.width, this.x));
        this.y = Math.max(0, Math.min(animation.canvas.height, this.y));

        this.glowIntensity += (Math.random() - 0.5) * 0.3;
        this.glowIntensity = Math.max(10, Math.min(20, this.glowIntensity));
    }

    draw(animation) {
        const ctx = animation.ctx;

        ctx.shadowBlur = this.glowIntensity;
        ctx.shadowColor = this.color;

        ctx.fillStyle = this.color;
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.radius, 0, Math.PI * 2);
        ctx.fill();

        ctx.shadowBlur = 0;
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const animation = new GlobalParticles('global-particles-canvas');
    animation.init();
});