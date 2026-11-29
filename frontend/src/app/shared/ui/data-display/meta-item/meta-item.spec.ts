import { ComponentFixture, TestBed } from '@angular/core/testing';
import { MetaItem } from './meta-item';

describe('MetaItem', () => {
  let component: MetaItem;
  let fixture: ComponentFixture<MetaItem>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [MetaItem],
    }).compileComponents();

    fixture = TestBed.createComponent(MetaItem);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
