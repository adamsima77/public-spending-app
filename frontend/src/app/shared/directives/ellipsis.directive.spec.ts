import { Component } from '@angular/core';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { EllipsisDirective } from './ellipsis.directive';

@Component({
  standalone: true,
  imports: [EllipsisDirective],
  template: '<span appEllipsis [matTooltip]="text">{{ text }}</span>',
})
class EllipsisHost {
  readonly text = 'A sample status label';
}

describe('EllipsisDirective', () => {
  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [EllipsisHost],
    }).compileComponents();
  });

  function createFixtureWithWidth(
    width: number,
    availableWidth = 300,
  ): {
    fixture: ComponentFixture<EllipsisHost>;
    element: HTMLElement;
  } {
    const fixture = TestBed.createComponent(EllipsisHost);
    const root = fixture.nativeElement as HTMLElement;
    const element = root.querySelector('span');

    if (!element) {
      throw new Error('Ellipsis test element not found.');
    }

    if (element.parentElement) {
      Object.defineProperty(element.parentElement, 'clientWidth', {
        configurable: true,
        value: availableWidth,
      });
    }
    Object.defineProperty(element, 'scrollWidth', { configurable: true, value: width });
    fixture.detectChanges();

    return { fixture, element };
  }

  it('keeps short text at its natural width', () => {
    const { fixture, element } = createFixtureWithWidth(180);

    expect(element.classList.contains('app-ellipsis')).toBe(false);
    expect(element.style.maxWidth).toBe('');
    fixture.destroy();
  });

  it('applies ellipsis when text exceeds 200 pixels', () => {
    const { fixture, element } = createFixtureWithWidth(201);

    expect(element.classList.contains('app-ellipsis')).toBe(true);
    expect(element.style.maxWidth).toBe('min(100%, 200px)');
    fixture.destroy();
  });

  it('respects a narrower parent width', () => {
    const { fixture, element } = createFixtureWithWidth(180, 150);

    expect(element.classList.contains('app-ellipsis')).toBe(true);
    fixture.destroy();
  });
});
