<?php
/**
 * Step 5: the widget classes, "Course Cards" and "Free Lectures".
 * Required from inside the elementor/widgets/register hook (com-core.php), the point at which
 * Elementor's Widget_Base class is guaranteed to exist.
 */

namespace ComCore;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

/** Shared basics: our category, our CSS/JS, no extra wrapper div, and never cached (the output comes from the database). */
abstract class Base_Widget extends Widget_Base {
	public function get_categories(): array {
		return [ 'concept-of-mathematics' ];
	}

	public function get_style_depends(): array {
		return [ 'com-components' ];
	}

	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	protected function is_dynamic_content(): bool {
		return true;
	}

	/** Grid columns per device, written into Elementor's generated CSS. */
	protected function add_columns_control( string $selector, int $desktop ): void {
		$this->add_responsive_control( 'columns', [
			'label'          => __( 'Columns', 'com-core' ),
			'type'           => Controls_Manager::SELECT,
			'options'        => [ '1' => '1', '2' => '2', '3' => '3', '4' => '4' ],
			'default'        => (string) $desktop,
			'tablet_default' => '2',
			'mobile_default' => '1',
			'selectors'      => [ "{{WRAPPER}} {$selector}" => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
		] );
	}
}

class Course_Cards_Widget extends Base_Widget {
	public function get_name(): string {
		return 'com-course-cards';
	}

	public function get_title(): string {
		return __( 'Course Cards', 'com-core' );
	}

	public function get_icon(): string {
		return 'eicon-posts-grid';
	}

	public function get_keywords(): array {
		return [ 'course', 'batch', 'cards', 'concept' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'content', [ 'label' => __( 'Courses', 'com-core' ) ] );

		$this->add_control( 'kind', [
			'label'   => __( 'Show', 'com-core' ),
			'type'    => Controls_Manager::SELECT,
			'options' => [ '' => __( 'All courses', 'com-core' ) ] + KINDS,
			'default' => '',
		] );

		$this->add_control( 'number', [
			'label'   => __( 'How many', 'com-core' ),
			'type'    => Controls_Manager::NUMBER,
			'min'     => 1,
			'max'     => 12,
			'default' => 3,
		] );

		$this->add_columns_control( '.com-cards', 3 );
		$this->end_controls_section();

		$this->start_controls_section( 'style', [ 'label' => __( 'Card', 'com-core' ), 'tab' => Controls_Manager::TAB_STYLE ] );

		$this->add_control( 'card_background', [
			'label'     => __( 'Background', 'com-core' ),
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .com-card' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'title_typography',
			'label'    => __( 'Title', 'com-core' ),
			'selector' => '{{WRAPPER}} .com-card__title',
		] );

		$this->end_controls_section();
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();
		echo render_course_grid( get_courses( (string) $settings['kind'], max( 1, (int) $settings['number'] ) ) ); // escaped inside
	}
}

class Free_Lectures_Widget extends Base_Widget {
	public function get_name(): string {
		return 'com-free-lectures';
	}

	public function get_title(): string {
		return __( 'Free Lectures', 'com-core' );
	}

	public function get_icon(): string {
		return 'eicon-youtube';
	}

	public function get_script_depends(): array {
		return [ 'com-video' ];
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'content', [ 'label' => __( 'Free lectures', 'com-core' ) ] );

		$this->add_control( 'number', [
			'label'       => __( 'How many', 'com-core' ),
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 8,
			'default'     => 4,
			'description' => __( "One per chapter course: set each course's free lecture in Courses → Course details.", 'com-core' ),
		] );

		$this->add_columns_control( '.com-lectures', 4 );
		$this->end_controls_section();
	}

	protected function render(): void {
		echo render_free_lectures( max( 1, (int) $this->get_settings_for_display( 'number' ) ) ); // escaped inside
	}
}
