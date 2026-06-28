class ParticleAnimation {
    constructor(canvasId) {
        this.canvas = document.getElementById(canvasId);
        this.ctx = this.canvas ? this.canvas.getContext('2d') : null;
        this.particles = [];
        this.connectionDistance = 150;
        this.particleCount = 80;
        this.colors = ['#2E7D32', '#1565C0', '#38a7aa', '#c6a961'];
        this.animationId = null;
    }

    init() {
        if (!this.canvas || !this.ctx) return;

        this.resize();
        window.addEventListener('resize', () => this.resize());

        // ایجاد ذرات
        for (let i = 0; i < this.particleCount; i++) {
            this.particles.push(new Particle(this));
        }

        this.animate();
    }

    resize() {
        this.canvas.width = window.innerWidth;
        this.canvas.height = window.innerHeight;
    }

    animate() {
        this.ctx.clearRect(0, 0, this.canvas.width, this.canvas.height);

        // به‌روزرسانی و رسم ذرات
        this.particles.forEach(particle => {
            particle.update(this);
            particle.draw(this);
        });

        // رسم خطوط اتصال
        for (let i = 0; i < this.particles.length; i++) {
            for (let j = i + 1; j < this.particles.length; j++) {
                const dx = this.particles[i].x - this.particles[j].x;
                const dy = this.particles[i].y - this.particles[j].y;
                const distance = Math.sqrt(dx * dx + dy * dy);

                if (distance < this.connectionDistance) {
                    const opacity = 1 - (distance / this.connectionDistance);
                    this.ctx.strokeStyle = `rgba(46, 125, 50, ${opacity * 0.3})`;
                    this.ctx.lineWidth = 1;
                    this.ctx.beginPath();
                    this.ctx.moveTo(this.particles[i].x, this.particles[i].y);
                    this.ctx.lineTo(this.particles[j].x, this.particles[j].y);
                    this.ctx.stroke();
                }
            }
        }

        this.animationId = requestAnimationFrame(() => this.animate());
    }
}

class Particle {
    constructor(animation) {
        this.animation = animation;
        this.x = Math.random() * animation.canvas.width;
        this.y = Math.random() * animation.canvas.height;
        this.vx = (Math.random() - 0.5) * 0.5;
        this.vy = (Math.random() - 0.5) * 0.5;
        this.radius = Math.random() * 3 + 2;
        this.color = animation.colors[Math.floor(Math.random() * animation.colors.length)];
        this.glowIntensity = Math.random() * 10 + 5;
    }

    update(animation) {
        this.x += this.vx;
        this.y += this.vy;

        // برخورد با دیواره‌ها
        if (this.x < 0 || this.x > animation.canvas.width) this.vx *= -1;
        if (this.y < 0 || this.y > animation.canvas.height) this.vy *= -1;

        // محدود کردن موقعیت
        this.x = Math.max(0, Math.min(animation.canvas.width, this.x));
        this.y = Math.max(0, Math.min(animation.canvas.height, this.y));

        // تغییر شدت درخشش
        this.glowIntensity += (Math.random() - 0.5) * 0.5;
        this.glowIntensity = Math.max(5, Math.min(15, this.glowIntensity));
    }

    draw(animation) {
        const ctx = animation.ctx;

        // افکت درخشش
        ctx.shadowBlur = this.glowIntensity;
        ctx.shadowColor = this.color;

        // رسم ذره
        ctx.fillStyle = this.color;
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.radius, 0, Math.PI * 2);
        ctx.fill();

        // حلقه بیرونی
        ctx.strokeStyle = this.color;
        ctx.lineWidth = 1;
        ctx.globalAlpha = 0.3;
        ctx.beginPath();
        ctx.arc(this.x, this.y, this.radius + 3, 0, Math.PI * 2);
        ctx.stroke();
        ctx.globalAlpha = 1;

        // ریست shadow
        ctx.shadowBlur = 0;
    }
}

// شروع انیمیشن
document.addEventListener('DOMContentLoaded', () => {
    const animation = new ParticleAnimation('particles-canvas');
    animation.init();
});