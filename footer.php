    </div><!-- #content -->

    <footer id="site-footer" class="bg-[linear-gradient(170deg,#0a2e0a_0%,#0f3d1a_40%,#0a2a12_100%)] relative overflow-hidden mt-20">

        <!-- Decorative blurs -->
        <div class="absolute -top-[120px] -left-[120px] w-[400px] h-[400px] bg-[radial-gradient(circle,rgba(22,163,74,0.18)_0%,transparent_70%)] rounded-full pointer-events-none"></div>
        <div class="absolute -bottom-[80px] -right-[80px] w-[350px] h-[350px] bg-[radial-gradient(circle,rgba(74,222,128,0.12)_0%,transparent_70%)] rounded-full pointer-events-none"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[300px] bg-[radial-gradient(ellipse,rgba(16,83,30,0.25)_0%,transparent_70%)] pointer-events-none"></div>

        <!-- Top divider line with gradient -->
        <div class="w-full h-[1px] bg-[linear-gradient(90deg,transparent_0%,rgba(74,222,128,0.4)_30%,rgba(22,163,74,0.6)_50%,rgba(74,222,128,0.4)_70%,transparent_100%)]"></div>

        <!-- Main footer content -->
        <div class="relative z-10 max-w-[1200px] mx-auto px-8 pt-16 pb-10">

            <div class="grid grid-cols-1 gap-12">

                <!-- Top row -->
                <div class="grid grid-cols-1 md:grid-cols-[2fr_1fr_1fr] gap-12 items-start">

                    <!-- Brand column -->
                    <div>
                        <!-- Logo / Brand -->
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-10 h-10 bg-gradient-to-br from-primary to-[#4ade80] rounded-full flex items-center justify-center shadow-[0_0_20px_rgba(74,222,128,0.35)]">
                                <span class="material-symbols-outlined text-white text-[1.25rem] [font-variation-settings:'FILL'_1]">eco</span>
                            </div>
                            <span class="font-display text-[1.25rem] font-black tracking-[0.08em] text-[#f0fdf4] uppercase">
                                <?php bloginfo('name'); ?>
                            </span>
                        </div>

                        <!-- Tagline -->
                        <p class="text-[#bbf7d0] text-sm leading-relaxed max-w-[300px] mb-7 font-normal">
                            <?php echo esc_html( amazonia_content( 'footer_tagline' ) ); ?>
                        </p>

                        <!-- Cultural badge -->
                        <div class="inline-flex items-center gap-2 bg-[rgba(74,222,128,0.1)] border border-[rgba(74,222,128,0.25)] rounded-full px-4 py-1.5 mb-7 backdrop-blur-md">
                            <span class="material-symbols-outlined text-[0.9rem] text-[#4ade80] [font-variation-settings:'FILL'_1]">location_on</span>
                            <span class="text-[0.7rem] text-[#86efac] font-semibold tracking-widest uppercase"><?php echo esc_html( amazonia_content( 'footer_location' ) ); ?></span>
                        </div>

                        <!-- Social links (WP Admin → Amazonia → Contenido del sitio → Redes y contacto) -->
                        <?php $footer_socials = amazonia_get_footer_socials(); ?>
                        <?php if ( $footer_socials ) : ?>
                        <div class="flex flex-wrap gap-3">
                            <?php foreach ( $footer_socials as $social ) : ?>
                            <a href="<?php echo esc_url( $social['url'] ); ?>" title="<?php echo esc_attr( $social['label'] ); ?>" aria-label="<?php echo esc_attr( $social['label'] ); ?>"<?php echo 0 === strpos( $social['url'], 'mailto:' ) ? '' : ' target="_blank" rel="noopener noreferrer"'; ?> class="w-[38px] h-[38px] bg-[rgba(22,163,74,0.85)] rounded-full flex items-center justify-center transition-all duration-300 shadow-[0_4px_15px_rgba(22,163,74,0.3)] hover:bg-[#4ade80] hover:-translate-y-0.5 hover:shadow-[0_8px_20px_rgba(74,222,128,0.5)] no-underline">
                                <?php if ( ! empty( $social['svg'] ) ) : ?>
                                    <span class="text-white flex"><?php echo amazonia_whatsapp_icon_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG estático. ?></span>
                                <?php else : ?>
                                    <span class="material-symbols-outlined text-white text-base" aria-hidden="true"><?php echo esc_html( $social['icon'] ); ?></span>
                                <?php endif; ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>

                    <!-- Quick Links -->
                    <div>
                        <h6 class="text-[0.7rem] font-bold tracking-[0.18em] uppercase text-[#4ade80] mb-5">
                            Explorar
                        </h6>
                        <ul class="list-none p-0 m-0 flex flex-col gap-3.5">
                            <li>
                                <a href="<?php echo esc_url( site_url('/about-us') ); ?>" class="text-[#d1fae5] text-sm no-underline transition-colors duration-200 inline-flex items-center gap-1.5 hover:text-[#4ade80]">
                                    <span class="w-1 h-1 bg-primary rounded-full shrink-0"></span>
                                    Sobre Nosotros
                                </a>
                            </li>
                            
                            
                            
                        </ul>
                    </div>

                    <!-- Policies -->
                    <div>
                        <h6 class="text-[0.7rem] font-bold tracking-[0.18em] uppercase text-[#4ade80] mb-5">
                            Legal
                        </h6>
                        <ul class="list-none p-0 m-0 flex flex-col gap-3.5">
                            <li>
                                <a href="<?php echo esc_url( site_url('/reembolso_devoluciones/') ); ?>" class="text-[#d1fae5] text-sm no-underline transition-colors duration-200 inline-flex items-center gap-1.5 hover:text-[#4ade80]">
                                    <span class="w-1 h-1 bg-primary rounded-full shrink-0"></span>
                                    Política de Devoluciones y Reembolsos
                                </a>
                            </li>
                            <li>
                                <a href="<?php echo esc_url( get_privacy_policy_url() ?: site_url('/politica-privacidad/') ); ?>" class="text-[#d1fae5] text-sm no-underline transition-colors duration-200 inline-flex items-center gap-1.5 hover:text-[#4ade80]">
                                    <span class="w-1 h-1 bg-primary rounded-full shrink-0"></span>
                                    Privacidad
                                </a>
                            </li>
                        </ul>
                    </div>

                </div>

                <!-- Bottom bar -->
                <div class="border-t border-[rgba(74,222,128,0.15)] pt-7 flex items-center justify-between flex-wrap gap-4">

                    <p class="m-0 text-[0.75rem] text-[#6ee7b7]">
                        &copy; <?php echo date('Y'); ?> <strong class="text-[#a7f3d0]"><?php bloginfo('name'); ?></strong> &mdash; <?php echo esc_html( amazonia_content( 'footer_copy' ) ); ?>
                    </p>

                    <p class="m-0 text-[0.75rem] text-[#6ee7b7]">
                        <?php esc_html_e( 'Elaborado por:', 'amazonia-theme' ); ?>
                        <a href="https://github.com/canon4" target="_blank" rel="noopener noreferrer" class="text-[#a7f3d0] font-semibold" style="text-decoration:underline;text-underline-offset:2px;">Diego Cañon Perez</a>
                    </p>

                    <div class="flex items-center gap-2">
                        <div class="w-1.5 h-1.5 bg-[#4ade80] rounded-full shadow-[0_0_6px_rgba(74,222,128,0.8)] animate-[footerPulse_2s_infinite]"></div>
                        <span class="text-[0.7rem] text-[#86efac] tracking-wider"><?php echo esc_html( amazonia_content( 'footer_made_with' ) ); ?></span>
                    </div>

                </div>

            </div>
        </div>

        <style>
            @keyframes footerPulse {
                0%, 100% { opacity: 1; transform: scale(1); }
                50%       { opacity: 0.5; transform: scale(1.4); }
            }
        </style>

    </footer>

</div><!-- #page -->

<!-- Side Cart UI -->
<div id="side-cart" class="fixed inset-y-0 right-0 w-[360px] max-w-[calc(100vw-2rem)] bg-white shadow-[0_0_60px_rgba(0,0,0,0.18)] z-[100] transform translate-x-full transition-transform duration-700 ease-[cubic-bezier(0.32,0.72,0,1)] flex flex-col border-l border-primary/10">
    <div class="flex items-center justify-between px-6 py-4 border-b border-primary/10 bg-gradient-to-r from-green-50 to-white">
        <div class="flex items-center gap-3">
            <span class="material-symbols-outlined text-primary text-[26px]">shopping_cart</span>
            <h3 class="text-base font-black text-slate-900 m-0 uppercase tracking-widest">Tu Selección</h3>
        </div>
        <button id="side-cart-close" class="rounded-full w-9 h-9 flex items-center justify-center bg-primary/8 hover:bg-primary hover:text-white text-slate-500 transition-all group border border-primary/10 cursor-pointer">
            <span class="material-symbols-outlined text-[18px] group-hover:rotate-90 transition-transform duration-300">close</span>
        </button>
    </div>

    <div class="side-cart-content flex-1 overflow-y-auto px-6 py-6 relative">
        <div class="widget_shopping_cart_content">
            <?php if ( function_exists('woocommerce_mini_cart') ) woocommerce_mini_cart(); ?>
        </div>
    </div>
</div>

<div id="side-cart-overlay" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm z-[90] opacity-0 pointer-events-none transition-opacity duration-700 ease-[cubic-bezier(0.32,0.72,0,1)]"></div>

<?php wp_footer(); ?>

</body>
</html>
