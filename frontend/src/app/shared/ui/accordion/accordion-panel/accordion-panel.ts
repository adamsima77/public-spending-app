import { ChangeDetectionStrategy, Component, input, signal } from '@angular/core';
import { MatExpansionModule } from '@angular/material/expansion';
import { MatIconModule } from '@angular/material/icon';
import { AccordionVariant } from '@shared/ui/accordion/accordion-wrapper/accordion.model';

@Component({
  changeDetection: ChangeDetectionStrategy.OnPush,
  exportAs: 'appAccordionPanel',
  imports: [MatExpansionModule, MatIconModule],
  selector: 'app-accordion-panel',
  styleUrl: './accordion-panel.scss',
  templateUrl: './accordion-panel.html',
})
export class AccordionPanel {
  readonly variant = input<AccordionVariant>('default');
  readonly expanded = input<boolean>(false);
  readonly disabled = input<boolean>(false);
  readonly icon = input<string | null>();
  readonly heading = input<string | null>();
  readonly description = input<string | null>();
  readonly hasOpened = signal(false);
  readonly noHover = input<boolean>(false);
}
